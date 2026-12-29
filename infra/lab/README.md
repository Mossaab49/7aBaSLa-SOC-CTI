# Virtual lab (PC1)

KVM, libvirt and virt-manager.

1. `networks/create-networks.sh` (once)
2. `vms/create-opnsense.sh <iso>`
3. `vms/create-win10.sh <iso>`
4. `vms/create-ubuntu-web.sh <iso>`

ISO files go in `/var/lib/libvirt/images/iso/`. DC-01 and FILE-01 were created in virt-manager.

| VM | Network | RAM | vCPU | Disk |
|---|---|---|---|---|
| OPNsense | WAN, LAN, DMZ | 2 GB | 2 | 20 GB |
| DC-01 | LAN | 4 GB | 2 | 60 GB |
| FILE-01 | LAN | 1.5 GB | 1 | 20 GB |
| WS-01 | LAN | 4 GB | 2 | 50 GB |
| WEB-01 | DMZ | 2 GB | 1 | 20 GB |

Start OPNsense first, then DC-01.
