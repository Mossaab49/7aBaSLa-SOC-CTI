#!/usr/bin/env python3
"""Cree (ou met a jour) les 3 playbooks du lab dans TheHive.
Usage : python3 create-playbooks.py      (compte TheHive avec le profil org-admin)"""
import base64
import getpass
import json
import urllib.error
import urllib.request

THEHIVE_URL = "http://100.100.101.101:9000/thehive"

CORTEX = ("On each **ip** or **hash** observable, run the Cortex analyzer `MISP_2_1`.\n\n"
          "- MISP knows the value: note the event name, the threat is confirmed\n"
          "- MISP does not know it: this is not proof that it is safe, keep checking\n")
FIN = ("- Add the ATT&CK technique {} in the TTPs of the case\n"
       "- Write a summary: what happened, when, which machine, what was done\n"
       "- If the IP or hash is new, send it to the CTI teammate for MISP\n"
       "- Close the case: True Positive (real attack) or False Positive (error)\n")
FIREWALL = ("In OPNsense, **Firewall > Aliases**: add the attacker IP to `blocked_ips`, then Apply.\n\n"
            "- IP added to the alias\n"
            "- New attempt from this IP: no answer\n"
            "- Lab only: remove 192.168.122.1 (Omarchy) from the alias after the test\n")

PLAYBOOKS = [
    {
        "name": "PB1-brute-force",
        "displayName": "PB1 - Brute force (T1110)",
        "titlePrefix": "[Brute force]",
        "description": "Many failed logins from the same IP. Wazuh rules 100103 (SSH) and 100106 (web site).",
        "severity": 2,
        "tags": ["playbook", "T1110"],
        "tasks": [
            ("1. Verify", "In Wazuh, **Threat Hunting > Events**, filter `data.srcip:<attacker IP>`.\n\n"
             "- How many failures, on which account, on which machine\n"
             "- Is there a SUCCESS after the failures? (rule 100100 or 5715 for SSH)\n"
             "- If yes, the account is compromised: set the severity to High\n"),
            ("2. Analyse", CORTEX),
            ("3. Contain", FIREWALL),
            ("4. Clean up", "Only if a login succeeded. On WEB-01:\n\n"
             "- See who is connected: `who`\n"
             "- Close the sessions of the account: `sudo pkill -KILL -u <account>`\n"
             "- Change its password: `sudo passwd <account>`\n"
             "- Check for unknown SSH keys: `cat ~/.ssh/authorized_keys`\n"),
            ("5. Conclude", FIN.format("T1110")),
        ],
    },
    {
        "name": "PB2-web-scan",
        "displayName": "PB2 - Scan or web attack (T1595)",
        "titlePrefix": "[Web scan]",
        "description": "Scan or web attack. Wazuh rules 100104 (blocked by the Suricata IPS) and 100149 (IOC known by MISP).",
        "severity": 2,
        "tags": ["playbook", "T1595"],
        "tasks": [
            ("1. Verify", "In Wazuh, **Threat Hunting > Events**, filter `data.src_ip:<attacker IP>`, then `data.srcip:<attacker IP>`.\n\n"
             "- Which Suricata signature, which port, which machine\n"
             "- Was everything blocked? Look for `data.alert.action:allowed`\n"
             "- Did the web server answer 200 to strange requests?\n"),
            ("2. Analyse", CORTEX),
            ("3. Contain", FIREWALL),
            ("4. Clean up", "Only if a request passed. On WEB-01:\n\n"
             "- Read the web logs: `sudo grep <attacker IP> /var/log/apache2/webapp_access.log`\n"
             "- Look for new files: `sudo find /var/www/webapp -type f -mmin -120`\n"
             "- Copy a suspicious file as evidence, then delete it\n"),
            ("5. Conclude", FIN.format("T1595")),
        ],
    },
    {
        "name": "PB3-windows-account",
        "displayName": "PB3 - Suspicious Windows account (T1136)",
        "titlePrefix": "[Windows account]",
        "description": "New Windows account or discovery command. Wazuh rules 100101 (account created) and 100102 (whoami).",
        "severity": 3,
        "tags": ["playbook", "T1136"],
        "tasks": [
            ("1. Verify", "In the alert, read `subjectUserName` (who created) and `targetUserName` (new account).\n\n"
             "- Ask the administrator: is this creation planned?\n"
             "- For whoami: read `user` and `parentImage` (the program that started it)\n"
             "- On the machine: `net user <account>`\n"),
            ("2. Analyse", CORTEX + "- In Wazuh, look at the 30 minutes before the alert on the same machine\n"),
            ("3. Contain", "On the machine, in an administrator terminal:\n\n"
             "- Disable the account: `net user <account> /active:no`\n"
             "- Domain account: same command on DC-01\n"),
            ("4. Clean up", "- Check the administrators: `net localgroup Administrators`\n"
             "- Delete the account: `net user <account> /delete`\n"
             "- Look for unknown scheduled tasks: `schtasks /query /fo table`\n"
             "- Change the password of the account that created it, if it was stolen\n"),
            ("5. Conclude", FIN.format("T1136 (account) or T1033 (whoami)")),
        ],
    },
]


def appel(methode, chemin, corps=None):
    requete = urllib.request.Request(
        THEHIVE_URL + "/api/v1/" + chemin, method=methode,
        data=json.dumps(corps).encode() if corps else None,
        headers={"Authorization": "Basic " + ACCES, "Content-Type": "application/json"})
    with urllib.request.urlopen(requete, timeout=30) as rep:
        texte = rep.read()
    return json.loads(texte) if texte else None


login = input("Compte TheHive (ex. nigo@7abasla.lab) : ").strip()
ACCES = base64.b64encode((login + ":" + getpass.getpass("Mot de passe : ")).encode()).decode()
try:
    existants = {m["name"]: m["_id"] for m in
                 appel("POST", "query", {"query": [{"_name": "listCaseTemplate"}]})}
    for pb in PLAYBOOKS:
        corps = dict(pb, tlp=2, pap=2, tasks=[
            {"title": t, "description": d, "group": "playbook", "order": i}
            for i, (t, d) in enumerate(pb["tasks"])])
        if pb["name"] in existants:
            appel("PATCH", "caseTemplate/" + existants[pb["name"]], corps)
            print("mis a jour :", pb["name"])
        else:
            appel("POST", "caseTemplate", corps)
            print("cree       :", pb["name"])
except urllib.error.HTTPError as erreur:
    print("ERREUR", erreur.code, erreur.read().decode()[:300])
