# devops-lab-azure

Laboratorio DevOps pessoal no Azure: 2 sistemas PHP (Dashboard Gamer e finops)
publicados com Nginx + Apache/PHP-FPM + MariaDB, configurados 100% por Ansible
e entregues por Jenkins. Ambientes DEV e PRD separados.

## Arquitetura
- VNET BORDA 10.10.0.0/16: PRD-EDGE (Nginx, HTTPS Let's Encrypt, login Entra ID) e PRD-MGMT (Ansible, Jenkins)
- VNET APP 10.20.0.0/16: PRD-WEB (Apache + PHP-FPM) e PRD-DB (MariaDB), sem IP publico, saida por NAT Gateway
- VNET-DEV 10.30.0.0/16: DEV-WEB e DEV-DB, sem IP publico, isolada da VNET APP
- Backup: cron 23h -> Managed Identity -> Azure Blob (gobirudobackupprd/backups)

## Fluxo de entrega
feature -> develop (Jenkins publica no DEV) -> aprovacao na tela de DEV -> PR para main -> Jenkins publica no PRD

## Estrutura
- apps/dashgamer, apps/finops: codigo e SQL
- ansible/: inventario, group_vars (prd/dev), roles common, mariadb, web, nginx, oauth2proxy, backup
- Jenkinsfile: validar PHP, validar Ansible, simular (--check), deploy, teste de fumaca

## Historico
Comecou na AWS (VPC, EC2, S3, IAM Role). A conta trial foi bloqueada e o lab
foi reconstruido no Azure a partir do Ansible e dos backups: a prova pratica de
que infraestrutura como codigo + backup fora da VM funcionam.
