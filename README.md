# gobirudo-devops-lab

![Rede animada](docs/rede-animada.gif)

Laboratório de DevOps montado do zero na AWS para hospedar dois sistemas que eu criei:
o **Dashboard Gamer** (minha coleção de jogos em cartas colecionáveis) e o **gobirudo-finops**
(controle financeiro pessoal). Os dois são PHP + MariaDB.

O foco não é o código dos apps. É **tudo em volta**: rede segura, servidores configurados por código,
entrega automática a cada mudança, HTTPS e backup testado.

**Ver a rede funcionando (animação):** https://gobirudo.github.io/devops-lab-azure/network/

## Em uma frase por peça

| Peça | O que faz | Analogia |
|---|---|---|
| **AWS VPC** | Rede privada com 3 sub-redes (pública, app, dados) | O terreno do condomínio |
| **Security Groups** | Cada servidor só aceita quem tem o "crachá" certo | Crachá na portaria |
| **NAT Gateway** | Servidores privados saem para a internet, ninguém entra | Portaria que recebe a pizza |
| **Nginx (PRD-EDGE)** | Recebe o visitante, cuida do HTTPS, repassa | O garçom |
| **Apache + PHP-FPM (PRD-WEB)** | Roda os 2 sites | A cozinha |
| **MariaDB (PRD-DB)** | Guarda os dados, só fala com o WEB | A despensa |
| **Ansible** | Configura os 4 servidores a partir de código | O síndico com a ordem de serviço |
| **Ansible Vault** | Senhas criptografadas dentro do repo | Cofre |
| **Jenkins** | A cada merge na main: valida, simula, publica e testa | A esteira da fábrica |
| **Backup** | Dump diário + S3 + Glacier + snapshots, com restore testado | O Veeam do lab |

## Arquitetura

```mermaid
flowchart LR
    U[Visitante] -->|HTTPS 443| EDGE
    DEV[git push] --> GH[GitHub] --> J
    subgraph VPC[AWS VPC 192.168.0.0/16 - us-east-2]
      subgraph PUB[Sub-rede pública]
        J[PRD-MGMT<br/>Jenkins + Ansible]
        EDGE[PRD-EDGE<br/>Nginx + Let's Encrypt]
      end
      subgraph APP[Sub-rede app]
        WEB[PRD-WEB<br/>Apache + PHP-FPM]
      end
      subgraph DATA[Sub-rede dados]
        DB[(PRD-DB<br/>MariaDB)]
      end
    end
    EDGE -->|80| WEB -->|3306| DB
    J -.->|SSH| EDGE & WEB & DB
    DB & WEB -.->|backup diário| S3[(S3 + Glacier)]
```

## Esteira de entrega (Jenkins)

`merge na main` → **1.** valida PHP → **2.** valida Ansible → **3.** simula (`--check`) → **4.** deploy → **5.** teste de fumaça.
Se um passo falha, os seguintes não rodam e o site continua como estava.

## Backup (regra 3-2-1)

Dump diário do banco e das capas (cron 03:00) → S3 via IAM Role (sem chave no servidor) →
Glacier após 30 dias → snapshots diários das VMs (AWS Backup). Teste de restore: [docs/restore.md](docs/restore.md).

## Estrutura

| Pasta | Conteúdo |
|---|---|
| `apps/` | Código dos 2 sistemas e seus scripts SQL |
| `ansible/` | Inventário, cofre e roles (common, mariadb, web, nginx, backup) |
| `Jenkinsfile` | A esteira |
| `docker/` | Exercício: Dashboard Gamer em Docker Compose |
| `docs/` | Página animada, diagramas, restore |

## Honestidade

Montei este lab estudando, com apoio de IA para tirar dúvidas e revisar. Quebrei e consertei várias vezes
(Security Group bloqueando o proxy, vhost padrão do Apache, hash de senha deixando o login lento). Sei explicar cada peça.

Repositórios originais: [gobirudo-games](https://github.com/gobirudo/gobirudo-games) · gobirudo-finops (privado) · gobirudo-infra (privado).
