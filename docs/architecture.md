# Architecture

![Topology](images/topology-flows.png)

## Networks

| Zone | Network | Machines |
|---|---|---|
| Lab WAN | 192.168.122.0/24 | PC1 .1, OPNsense .202 |
| LAN | 192.168.10.0/24 | gateway .1, DC-01 .10, FILE-01 .20, WS-01 (DHCP) |
| DMZ | 192.168.20.0/24 | gateway .1, WEB-01 .10 |
| Tailscale | 100.64.0.0/10 | PC1, PC2, PC3, CTI-01, MISP-01, Kali |

## Ports

| Port | Host | Service |
|---|---|---|
| 1514, 1515 | PC2 | Wazuh agents |
| 443 | PC2 | Wazuh dashboard |
| 9200 | PC2 | Wazuh indexer |
| 9000, 9443 | PC2 | TheHive |
| 443 | MISP-01 | MISP |
| 8080 | CTI-01 | OpenCTI |
| 8888 | Kali | CALDERA |
| 80, 2222-2224 | OPNsense WAN | Web server and SSH forwards |

## Domain

`7aBaSLa.lab` (NetBIOS `7ABASLA`), controller DC-01. WS-01 and FILE-01 are members.
