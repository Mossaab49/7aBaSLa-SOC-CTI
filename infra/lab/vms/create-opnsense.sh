#!/usr/bin/env bash
# VM OPNsense : 2 Go RAM, 2 vCPU, 20 Go. Cartes : vtnet0=WAN, vtnet1=LAN, vtnet2=DMZ.
# Usage : ./create-opnsense.sh /var/lib/libvirt/images/iso/OPNsense-XX.X-dvd-amd64.iso
set -euo pipefail
ISO="${1:?Donne le chemin du fichier ISO OPNsense}"
export LIBVIRT_DEFAULT_URI=qemu:///system
virt-install \
  --name opnsense \
  --memory 2048 --vcpus 2 --cpu host-passthrough \
  --disk size=20,format=qcow2,bus=virtio \
  --cdrom "$ISO" \
  --osinfo detect=on,require=off \
  --network network=default,model=virtio \
  --network network=lab-lan,model=virtio \
  --network network=lab-dmz,model=virtio \
  --graphics spice
