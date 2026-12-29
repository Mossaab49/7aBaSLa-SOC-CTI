#!/usr/bin/env python3
"""Integration Wazuh -> TheHive.
Wazuh lance ce script pour chaque alerte choisie. Le script cree une alerte dans
TheHive, avec le bon playbook (case template) et les observables a analyser."""
import ipaddress
import json
import re
import sys
import time

import requests

THEHIVE_URL = "http://100.100.101.101:9000/thehive"
KEY_FILE = "/var/ossec/etc/thehive.key"
LOG_FILE = "/var/ossec/logs/integrations.log"

# Quelle regle Wazuh ouvre quel playbook
PLAYBOOKS = {
    "100103": "PB1-brute-force", "100106": "PB1-brute-force",
    "100104": "PB2-web-scan", "100149": "PB2-web-scan",
    "100101": "PB3-windows-account", "100102": "PB3-windows-account",
}
# Nos propres machines : pas besoin de les analyser
NOS_RESEAUX = [ipaddress.ip_network(n) for n in (
    "0.0.0.0/32", "127.0.0.0/8", "192.168.10.0/24", "192.168.20.0/24",
    "192.168.122.202/32", "100.100.101.101/32")]
SHA256 = re.compile(r"\b[a-f0-9]{64}\b", re.I)


def log(texte):
    with open(LOG_FILE, "a") as f:
        f.write(time.strftime("%Y/%m/%d %H:%M:%S") + " custom-thehive: " + texte + "\n")


def champs(valeur, nom=""):
    """Met tous les champs de l'alerte a plat : {"win.eventdata.user": "..."}."""
    if isinstance(valeur, dict):
        plat = {}
        for cle, v in valeur.items():
            plat.update(champs(v, nom + "." + cle if nom else cle))
        return plat
    return {nom: str(valeur).replace("\\\\", "\\")}


def observables(alerte, data):
    """Les elements a analyser : IP, hash, machine et compte Windows."""
    trouve = []
    for valeur in data.values():
        try:
            ip = ipaddress.ip_address(valeur)
        except ValueError:
            trouve += [("hash", h.lower()) for h in SHA256.findall(valeur)]
            continue
        if not any(ip in r for r in NOS_RESEAUX):
            trouve.append(("ip", str(ip)))
    agent = alerte.get("agent", {})
    if agent.get("id", "000") != "000":
        trouve.append(("hostname", agent["name"]))
    compte = data.get("win.eventdata.targetUserName") or data.get("win.eventdata.user")
    if compte:
        trouve.append(("other", compte))
    return list(dict.fromkeys(trouve))


def construire(alerte):
    """Transforme l'alerte Wazuh en alerte TheHive."""
    regle, agent = alerte["rule"], alerte.get("agent", {})
    data = champs(alerte.get("data", {}))
    obs = observables(alerte, data)
    # Meme regle + memes observables + meme heure = une seule alerte TheHive
    cible = "-".join(v[:40] for _, v in obs) or agent.get("name", "wazuh")
    reference = "{}-{}-{}".format(regle["id"], time.strftime("%Y%m%d%H"), cible)[:120]
    details = "\n".join("{}: {}".format(k, v) for k, v in data.items())
    details = (details or alerte.get("full_log", ""))[:3000].replace("```", "'''")
    return {
        "type": "wazuh",
        "source": "Wazuh",
        "sourceRef": reference,
        "title": regle.get("description", "Wazuh alert")[:250],
        "description": "| Field | Value |\n|---|---|\n"
                       "| Rule | {} (level {}) |\n| Agent | {} |\n| Time | {} |\n\n"
                       "```\n{}\n```".format(regle["id"], regle["level"],
                                             agent.get("name", "-"),
                                             alerte.get("timestamp", "-"), details),
        "severity": 3 if int(regle["level"]) >= 12 else 2,
        "tlp": 2,
        "pap": 2,
        "tags": ["wazuh", "rule:" + regle["id"]] + regle.get("mitre", {}).get("id", []),
        "caseTemplate": PLAYBOOKS[regle["id"]],
        "observables": [{"dataType": t, "data": v} for t, v in obs],
    }


def main():
    with open(sys.argv[1]) as f:
        alerte = json.load(f)
    regle = alerte["rule"]["id"]
    if regle not in PLAYBOOKS:
        return
    corps = construire(alerte)
    with open(KEY_FILE) as f:
        cle = f.read().strip()
    try:
        rep = requests.post(THEHIVE_URL + "/api/v1/alert", json=corps, timeout=10,
                            headers={"Authorization": "Bearer " + cle})
    except requests.RequestException as erreur:
        log("ERREUR TheHive ne repond pas : {}".format(erreur))
        return
    if rep.status_code == 201:
        log("regle {} -> alerte creee ({})".format(regle, corps["caseTemplate"]))
    elif "already exist" in rep.text:
        log("regle {} -> deja dans TheHive cette heure-ci".format(regle))
    else:
        log("ERREUR TheHive {} : {}".format(rep.status_code, rep.text[:300]))


if __name__ == "__main__":
    main()
