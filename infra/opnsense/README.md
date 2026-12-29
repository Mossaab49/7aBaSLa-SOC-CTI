# OPNsense and Suricata

Do not commit the exported `config.xml`: it contains password hashes and keys.

## Aliases
- `rfc1918`: private networks
- `wazuh_ports`: 1514, 1515
- `blocked_ips`: addresses banned during incident response

## DMZ rules (first match wins)
| # | Action | Destination | Port |
|---|---|---|---|
| 1 | Pass | PC2 | 1514, 1515 |
| 2 | Pass | PC2 | ICMP |
| 3 | Block | rfc1918 | any |
| 4 | Pass | any | any |

LAN: logs to Wazuh, block LAN to DMZ, allow the rest.

The WAN port forwards use `rdr pass`, so the `blocked_ips` exclusion is set in the forwards themselves (source: inverted `blocked_ips`).

## Suricata
WAN interface, ET Open (scan, exploit, attack_response) and abuse.ch lists. IPS mode (Netmap), with SID 2009358 and 2024364 set to drop.
