# Integrations

| File | Role |
|---|---|
| `custom-thehive.py` | Sends six rules to TheHive with a playbook |
| `create-playbooks.py` | Creates playbooks PB1, PB2, PB3 |
| `custom-misp-push.py` | Adds indicators of `cti_lab` alerts to MISP |
| `fake-misp-test.py` | Local test of the script above |
| `custom-misp` | F12 lookup (100149), to be added from the CTI side |

API keys stay on the server, never in Git. Example block for `ossec.conf`:

```xml
<integration>
  <name>custom-thehive</name>
  <rule_id>100101,100102,100103,100104,100106,100149</rule_id>
  <alert_format>json</alert_format>
</integration>
```
