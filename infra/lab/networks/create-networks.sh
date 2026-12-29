#!/usr/bin/env bash
# Crée et démarre les réseaux lab-lan et lab-dmz.
# On peut le relancer sans risque : ce qui existe déjà est sauté.
set -euo pipefail
cd "$(dirname "$0")"
export LIBVIRT_DEFAULT_URI=qemu:///system

virsh net-autostart default >/dev/null
virsh net-info default | grep -q 'Active:.*yes' || virsh net-start default

for n in lab-lan lab-dmz; do
  if ! virsh net-info "$n" >/dev/null 2>&1; then
    virsh net-define "$n.xml"
  else
    echo "$n existe déjà"
  fi
  virsh net-info "$n" | grep -q 'Active:.*yes' || virsh net-start "$n"
  virsh net-autostart "$n" >/dev/null
done

virsh net-list --all
