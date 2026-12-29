#!/usr/bin/env bash
# VM Ubuntu Server 24.04 (serveur web, DMZ) : 2 Go RAM, 1 vCPU, 20 Go. IP fixe 192.168.20.10/24, passerelle 192.168.20.1.
# Usage : ./create-ubuntu-web.sh /var/lib/libvirt/images/iso/ubuntu-24.04.X-live-server-amd64.iso
set -euo pipefail
ISO="${1:?Donne le chemin du fichier ISO Ubuntu Server}"
export LIBVIRT_DEFAULT_URI=qemu:///system
virt-install \
  --name ubuntu-web \
  --memory 2048 --vcpus 1 --cpu host-passthrough \
  --disk size=20,format=qcow2,bus=virtio \
  --cdrom "$ISO" \
  --osinfo detect=on,require=off \
  --network network=lab-dmz,model=virtio \
  --graphics spice
