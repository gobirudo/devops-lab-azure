# devops-lab-azure

Laboratorio DevOps pessoal no Azure: 2 sistemas PHP (Dashboard Gamer e finops)
publicados com Nginx + Apache/PHP-FPM + MariaDB, configurados 100% por Ansible
e entregues por Jenkins. Ambientes DEV e PRD separados.

## Veja funcionando

| | |
|---|---|
| **Blueprint interativo** (guia completo, 114 etapas, painel "Deu pau?" em cada uma) | https://blueprint.gobirudo.online |
| **Diagrama da arquitetura** (fluxos clicaveis) | https://diagrama.gobirudo.online |
| Fonte do blueprint neste repo | [`docs/blueprint/`](docs/blueprint/) |

## Arquitetura
- VNET-001 10.10.0.0/16: SRV-EDGE (Nginx, HTTPS Let's Encrypt, login Entra ID) e SRV-MGMT (Ansible, Jenkins). Unicos com IP publico
- VNET-002 10.20.0.0/16: SRV-APP (Apache + PHP-FPM) e SRV-DB (MariaDB), sem IP publico, saida por NAT Gateway
- VNET-004 10.40.0.0/16: SRV-DEV-APP e SRV-DEV-DB, isolada da producao (peering so com a VNET-001)
- NSG por VM com deny explicito entre VNets
- Backup: cron 23h -> Managed Identity -> Azure Blob (versionamento + soft delete)

## Fluxo de entrega
feature -> develop (Jenkins publica no DEV) -> aprovacao na tela de DEV -> PR para main -> Jenkins publica no PRD

## Estrutura
- apps/dashgamer, apps/finops: codigo e SQL
- ansible/: inventario, group_vars (prd/dev), cofre (vault), roles common, mariadb, web, nginx, oauth2proxy, backup
- Jenkinsfile: validar PHP, validar Ansible, simular (--check), deploy, teste de fumaca
- docs/blueprint/: o guia interativo (abre direto no navegador)
- docs/network/: o diagrama

## Historico
Comecou na AWS (VPC, EC2, S3, IAM Role). A conta trial foi bloqueada e o lab
foi reconstruido no Azure a partir do Ansible e dos backups: a prova pratica de
que infraestrutura como codigo + backup fora da VM funcionam.
