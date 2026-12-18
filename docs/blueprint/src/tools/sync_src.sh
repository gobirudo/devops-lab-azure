#!/bin/bash
# Copia os arquivos reais do repo para arquivos/ (os quadros "Arquivo completo" do guia),
# trocando chaves e IDs reais por FALSOS. Rode depois de mudar uma role, o inventario ou o Jenkinsfile.
# Uso: tools/sync_src.sh            (repo = o git onde esta pasta mora)
#      REPO=~/devops-lab-azure tools/sync_src.sh
D=$(cd "$(dirname "$0")/.." && pwd)
R=${REPO:-$(git -C "$D" rev-parse --show-toplevel 2>/dev/null)}
[ -d "$R/ansible" ] || { echo "Repo nao encontrado. Use REPO=caminho/do/repo"; exit 1; }
S=$D/arquivos
rm -rf "$S"; mkdir -p "$S"
cd "$R" && for f in Jenkinsfile .gitignore ansible/ansible.cfg ansible/inventories/hosts.ini ansible/inventories/group_vars/*/vars.yml ansible/playbooks/site.yml ansible/roles/*/tasks/main.yml ansible/roles/*/handlers/main.yml; do mkdir -p "$S/$(dirname $f)"; cp "$f" "$S/$f"; done
cd "$S" && grep -rl adminjuan . | xargs -r sed -i 's/adminjuan/labadmin/g'; grep -rlE 'ssh-ed25519|entra_(tenant|client)_id' . | xargs -r sed -i -E \
 -e 's/(chave_mgmt: ).*/\1"ssh-ed25519 AAAAC3NzaFALSOtroquePelaSuaChaveDoMGMT ansible@SRV-MGMT"/' \
 -e 's/(chave_pc: ).*/\1"ssh-ed25519 AAAAC3NzaFALSOtroquePelaSuaChaveDoPC juan-casa"/' \
 -e 's/(entra_tenant_id: ).*/\1"00000000-FALSO-0000-0000-000000000000"/' \
 -e 's/(entra_client_id: ).*/\1"11111111-FALSO-1111-1111-111111111111"/'
grep -rnE 'ssh-ed25519 AAAAC3NzaC1|[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}' . && echo "ATENCAO: sobrou ID real" || echo limpo
