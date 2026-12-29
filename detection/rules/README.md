# Wazuh rules

| File | Rules | Content |
|---|---|---|
| `local_rules.xml` | 100100-100106 | SSH, Windows accounts, Suricata IPS, web store |
| `windows_rules.xml` | 100200-100202 | Windows discovery commands |
| `linux_rules.xml` | 100210-100212 | Sensitive actions on Linux |
| `misp_f12.xml` | 100149 | MISP match |

Copy them to `/var/ossec/etc/rules/` on the manager, check with `wazuh-analysisd -t`, then restart Wazuh.
