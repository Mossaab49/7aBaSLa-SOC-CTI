#!/usr/bin/env bash
# VM Windows 10 (poste employé, LAN) : 4 Go RAM, 2 vCPU, 50 Go. SATA + e1000e = pas de pilote à ajouter.
# Usage : ./create-win10.sh /var/lib/libvirt/images/iso/Win10_22H2_French_x64.iso
set -euo pipefail
ISO="${1:?Donne le chemin du fichier ISO Windows 10}"
export LIBVIRT_DEFAULT_URI=qemu:///system
virt-install \
  --name win10 \
  --memory 4096 --vcpus 2 --cpu host-passthrough \
  --disk size=50,format=qcow2,bus=sata \
  --cdrom "$ISO" \
  --osinfo win10 \
  --network network=lab-lan,model=e1000e \
  --graphics spice
