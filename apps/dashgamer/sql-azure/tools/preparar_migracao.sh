#!/usr/bin/env bash
# =====================================================================
# preparar_migracao.sh = junta tudo que o PaaS precisa, num comando so.
# Roda no SRV-MGMT, de dentro do repo:
#   bash apps/dashgamer/sql-azure/tools/preparar_migracao.sh SRV-APP
#
# O que faz (tudo cai em ~/paas/):
#   1) leva o exportar_dados.php para a VM APP e roda la (com sudo,
#      porque ele le o /etc/gobirudo-games/db.php) -> ~/paas/dados-azure.sql
#   2) copia as capas (/var/www/uploads_loja da VM APP)
#   3) monta ~/paas/dashgamer.zip = pasta app/ + uploads/ (capas)
#      Esse zip e o que vai no "Publish files" do App Service.
# Nao muda nada nas VMs (so cria/apaga arquivo em /tmp da APP).
# =====================================================================
set -euo pipefail

APP="${1:-SRV-APP}"                              # nome/IP da VM APP
REPO="$(git rev-parse --show-toplevel)"          # raiz do repo
SAIDA="$HOME/paas"

rm -rf "$SAIDA" && mkdir -p "$SAIDA/zip"

echo "== 1/3 Exportando dados do MariaDB (pode pedir a senha do sudo da $APP)"
scp -q "$REPO/apps/dashgamer/sql-azure/tools/exportar_dados.php" "$APP:/tmp/exportar_dados.php"
ssh -t "$APP" "sudo php /tmp/exportar_dados.php > /tmp/dados-azure.sql; rm -f /tmp/exportar_dados.php"
scp -q "$APP:/tmp/dados-azure.sql" "$SAIDA/dados-azure.sql"
ssh "$APP" "rm -f /tmp/dados-azure.sql"
grep -c '^INSERT' "$SAIDA/dados-azure.sql" | xargs echo "   linhas INSERT:"

echo "== 2/3 Copiando as capas (tar pelo ssh, sem sudo: a pasta e 0755)"
cp -r "$REPO/apps/dashgamer/app/." "$SAIDA/zip/"
mkdir -p "$SAIDA/zip/uploads"
ssh "$APP" "tar czf - -C /var/www/uploads_loja ." | tar xzf - -C "$SAIDA/zip/uploads"
ls "$SAIDA/zip/uploads" | wc -l | xargs echo "   capas:"

echo "== 3/3 Montando o zip (arquivos na RAIZ do zip, sem pasta app/ por cima)"
cd "$SAIDA/zip" && python3 -m zipfile -c "$SAIDA/dashgamer.zip" $(ls -A)
ls -lh "$SAIDA/dashgamer.zip" "$SAIDA/dados-azure.sql"
echo "Pronto. Baixe os 2 arquivos de ~/paas/ para o PC (painel SFTP do MobaXterm)."
