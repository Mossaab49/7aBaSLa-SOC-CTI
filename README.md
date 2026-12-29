# 7aBaSLa: Integrated SOC and Cyber Threat Intelligence Lab

Academic project, ENSA Tangier, Cybersecurity Engineering, 2026-2027.

A small virtual company is defended by a SOC and enriched with threat intelligence, using open-source security tools.

![Concept](docs/images/architecture-concept.png)

## Authors

| Author | Part |
|---|---|
| Mossaab Saouti | SOC: lab, OPNsense and Suricata, Wazuh and detection rules, TheHive, Cortex, Wazuh to MISP |
| Safwane Damir | CTI: MISP, OpenCTI, MITRE ATT&CK, local AI assistant, CALDERA |

## Architecture

| Host | Role | Content |
|---|---|---|
| PC1 (Omarchy) | Company | KVM: OPNsense, DC-01, FILE-01, WS-01, WEB-01 |
| PC2 (Linux Mint) | SOC | Docker: Wazuh, TheHive, Cortex |
| PC3 (Windows 11) | CTI and attack | VMware: OpenCTI, MISP, Kali with CALDERA |

The hosts are linked by Tailscale. See [docs/architecture.md](docs/architecture.md).

## Repository layout

| Folder | Content |
|---|---|
| `docs/` | Architecture, addresses, ports, diagrams |
| `infra/` | Lab scripts, firewall and SOC deployment notes |
| `detection/` | Wazuh rules and integrations |
| `cti/` | CTI part |
| `attack/` | CALDERA scenarios |
| `apps/webapp/` | 7aBaSLa Store, the training target |
| `report/` | Final report (LaTeX and PDF) |

## Warning

The web application is a training target. Run it only in the isolated lab, never on the Internet.
No password, API key or private key belongs in this repository.
