#!/usr/bin/env python3
"""Integration Wazuh -> MISP (sens ECRITURE / "push").

Wazuh lance ce script pour chaque alerte choisie (voir le bloc <integration>
dans ossec.conf). Le script prend l'IOC de l'alerte (IP, hash, domaine) et le
POUSSE dans MISP : il l'ajoute comme attribut a UN evenement "du jour", en
evitant les doublons.

NOM DIFFERENT de custom-misp (le script de CONSULTATION du camarade, regle
100149). Ici on ECRIT dans MISP, on ne lit pas.

Appel par Wazuh : custom-misp-push <fichier_alerte> <cle_api> <url_misp>
  - argv[1] = chemin du fichier JSON de l'alerte (donne par Wazuh)
  - argv[2] = cle API MISP (champ <api_key> de ossec.conf) -- doit avoir le
              droit d'ECRITURE/publication
  - argv[3] = URL de base de MISP (champ <hook_url> de ossec.conf)
"""
import ipaddress
import json
import os
import re
import sys
import time

import requests
import urllib3

urllib3.disable_warnings(urllib3.exceptions.InsecureRequestWarning)  # labo : certif auto-signe

# ---------------------------------------------------------------------------
# Reglages (a adapter si besoin)
# ---------------------------------------------------------------------------
LOG_FILE = "/var/ossec/logs/integrations.log"
# Cache de l'evenement du jour : on evite de le rechercher a chaque alerte.
CACHE_FILE = "/tmp/custom-misp-push.event"
# Pause apres une panne MISP, pour ne pas marteler un MISP injoignable.
PAUSE_FILE = "/tmp/custom-misp-push.pause"
PAUSE = 60  # secondes

# Nos propres machines : on NE les exporte PAS vers MISP (ce ne sont pas des IOC).
# L'attaquant du labo (192.168.122.1) n'est PAS dans cette liste -> il sera exporte.
NOS_RESEAUX = [ipaddress.ip_network(n) for n in (
    "127.0.0.0/8",
    "192.168.10.0/24",      # LAN (DC-01, WS-01)
    "192.168.20.0/24",      # DMZ (WEB-01, FILE-01)
    "192.168.122.202/32",   # OPNsense (WAN)
    "100.100.101.101/32",   # Mint (manager Wazuh)
)]

# Champs d'IP lus dans l'alerte, avec le type MISP a utiliser.
CHAMPS_SRC = ("srcip", "src_ip")                 # -> ip-src
CHAMPS_DST = ("dstip", "dest_ip")                # -> ip-dst
HASH_RE = re.compile(r"\b(?:[a-f0-9]{64}|[a-f0-9]{40}|[a-f0-9]{32})\b", re.I)
PUBLIER = True   # publier l'evenement apres ajout (visible tout de suite en demo)

TIMEOUT = 15


def log(texte):
    with open(LOG_FILE, "a") as f:
        f.write(time.strftime("%Y/%m/%d %H:%M:%S") + " custom-misp-push: " + texte + "\n")


def ip_a_exporter(valeur):
    try:
        adresse = ipaddress.ip_address(valeur)
    except ValueError:
        return False
    return not any(adresse in reseau for reseau in NOS_RESEAUX)


def iocs_de_alerte(alerte):
    """Retourne la liste des IOC a pousser : [(type_misp, categorie, valeur), ...]."""
    data = alerte.get("data", {})
    win = data.get("win", {}).get("eventdata", {})
    syscheck = alerte.get("syscheck", {})
    trouve = []

    def ajoute(type_misp, categorie, valeur):
        if valeur and (type_misp, valeur) not in [(t, v) for t, _, v in trouve]:
            trouve.append((type_misp, categorie, valeur))

    # IP source (l'attaquant dans les scans / force brute)
    for champ in CHAMPS_SRC:
        v = data.get(champ) or win.get("sourceIp")
        if v and ip_a_exporter(v):
            ajoute("ip-src", "Network activity", v)
    # IP destination (ex. rappel C2 sortant)
    for champ in CHAMPS_DST:
        v = data.get(champ) or win.get("destinationIp")
        if v and ip_a_exporter(v):
            ajoute("ip-dst", "Network activity", v)
    # Hash (Sysmon "hashes" ou integrite de fichier)
    texte = re.sub(r"IMPHASH=\w+", "", win.get("hashes", ""), flags=re.I)
    texte += " " + syscheck.get("sha256_after", "")
    for h in HASH_RE.findall(texte):
        taille = {32: "md5", 40: "sha1", 64: "sha256"}[len(h)]
        ajoute(taille, "Payload delivery", h.lower())
    # Domaine (si une regle le decode dans data.domain / data.query)
    for champ in ("domain", "query", "dns_query"):
        v = data.get(champ)
        if v and "." in str(v):
            ajoute("domain", "Network activity", str(v).lower())
    return trouve


class Misp:
    def __init__(self, url, cle):
        self.url = url.rstrip("/")
        self.session = requests.Session()
        self.session.headers.update({
            "Authorization": cle,
            "Accept": "application/json",
            "Content-Type": "application/json",
        })
        self.session.verify = False

    def _post(self, chemin, corps):
        rep = self.session.post(self.url + chemin, json=corps, timeout=TIMEOUT)
        rep.raise_for_status()
        return rep.json() if rep.text.strip() else {}

    def attribut_existe(self, valeur):
        """Anti-doublon : l'IOC est-il DEJA quelque part dans MISP ?"""
        rep = self._post("/attributes/restSearch",
                         {"returnFormat": "json", "value": valeur, "limit": 1})
        return bool(rep.get("response", {}).get("Attribute"))

    def evenement_du_jour(self, info):
        """Trouve l'evenement 'info' ou le cree. Renvoie son id."""
        # 1) cache local (meme jour) ?
        if os.path.exists(CACHE_FILE):
            try:
                cache = json.load(open(CACHE_FILE))
                if cache.get("info") == info:
                    return cache["id"]
            except (ValueError, KeyError):
                pass
        # 2) deja dans MISP ?
        rep = self._post("/events/restSearch",
                         {"returnFormat": "json", "eventinfo": info, "limit": 1})
        evts = rep.get("response", [])
        if evts:
            eid = str(evts[0]["Event"]["id"])
        else:
            # 3) creation
            rep = self._post("/events/add", {"Event": {
                "info": info,
                "distribution": "0",     # votre organisation seulement
                "analysis": "0",         # Initial
                "threat_level_id": "3",  # Low
            }})
            eid = str(rep["Event"]["id"])
            log("evenement cree id=%s (%s)" % (eid, info))
        json.dump({"info": info, "id": eid}, open(CACHE_FILE, "w"))
        return eid

    def ajoute_attribut(self, eid, type_misp, categorie, valeur, commentaire):
        self._post("/attributes/add/%s" % eid, {
            "type": type_misp, "category": categorie, "value": valeur,
            "to_ids": True, "comment": commentaire,
        })

    def publie(self, eid):
        self._post("/events/publish/%s" % eid, {})


def main():
    if len(sys.argv) < 4:
        log("ERREUR : appel sans cle API ou URL (argv=%s)" % sys.argv[1:])
        return
    with open(sys.argv[1]) as f:
        alerte = json.load(f)
    cle, url = sys.argv[2], sys.argv[3]

    # Ne pas re-exporter ce que le script de CONSULTATION (custom-misp) a injecte.
    if alerte.get("data", {}).get("integration", "").startswith("custom-misp"):
        return

    iocs = iocs_de_alerte(alerte)
    if not iocs:
        return

    # Pause si MISP vient de tomber.
    if os.path.exists(PAUSE_FILE) and time.time() - os.path.getmtime(PAUSE_FILE) < PAUSE:
        return

    info = "Wazuh CTI-LAB auto-push " + time.strftime("%Y-%m-%d")
    regle = alerte.get("rule", {})
    commentaire = "Wazuh rule %s (%s) agent=%s" % (
        regle.get("id", "?"), regle.get("description", ""),
        alerte.get("agent", {}).get("name", "?"))

    misp = Misp(url, cle)
    try:
        eid = None
        ajoutes = 0
        for type_misp, categorie, valeur in iocs:
            if misp.attribut_existe(valeur):
                log("doublon ignore : %s=%s (deja dans MISP)" % (type_misp, valeur))
                continue
            if eid is None:
                eid = misp.evenement_du_jour(info)
            misp.ajoute_attribut(eid, type_misp, categorie, valeur, commentaire)
            log("ajoute : %s=%s -> evenement %s" % (type_misp, valeur, eid))
            ajoutes += 1
        if ajoutes and PUBLIER and eid is not None:
            misp.publie(eid)
    except requests.RequestException as erreur:
        open(PAUSE_FILE, "w").close()
        log("ERREUR MISP : %s" % erreur)


if __name__ == "__main__":
    main()
