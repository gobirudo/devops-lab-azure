# Dashgamer: de 3 VMs (IaaS) para PaaS gratuito (Azure)

Case de evolução arquitetural e FinOps: o mesmo app PHP sai de 3 VMs e vai para
**App Service F1 (Free)** + **Azure SQL Database (oferta Free, serverless)**, com custo US$ 0,00.
Os arquivos das VMs continuam iguais: `apps/dashgamer/sql/` (MariaDB) fica como está e o
"depois" mora em `apps/dashgamer/sql-azure/` (T-SQL).

## Antes x depois

| | Antes (IaaS) | Depois (PaaS) |
|---|---|---|
| Borda/HTTPS | SRV-EDGE (Nginx + Let's Encrypt) | App Service (HTTPS pronto em `*.azurewebsites.net`) |
| App | SRV-APP (Apache + PHP-FPM 8.3) | App Service Linux, PHP 8.3, plano F1 |
| Banco | SRV-DB (MariaDB 10.11) | Azure SQL Database Free (serverless, pausa sozinho) |
| Config | `/etc/gobirudo-games/db.php` (Ansible + Vault) | Application Settings (variáveis de ambiente) |
| Patch do SO | Eu (apt, Ansible) | Microsoft |
| Custo | 3 VMs ligadas | US$ 0,00 (dentro dos limites free) |

## O que mudou no código

**Conexão** (`app/lib/conexao.php`): com `DB_DRIVER=sqlsrv` usa `pdo_sqlsrv` e lê
`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` das Application Settings. Sem essa variável, continua
no modo VMs (MariaDB + `/etc/gobirudo-games/db.php`). Tenta conectar 4 vezes, com 5 s entre as
tentativas, para aguentar o banco acordando (cold start).

**Queries** reescritas num SQL que serve para os dois bancos:

| Arquivo | MariaDB | Agora (MariaDB e SQL Server) |
|---|---|---|
| `admin/index.php` | `SUM(imagem IS NOT NULL)` | `SUM(CASE WHEN ... THEN 1 ELSE 0 END)` |
| `admin/perfil.php` | `ON DUPLICATE KEY UPDATE` | `SELECT COUNT` e depois `UPDATE` ou `INSERT` |
| `admin/login.php`, `entra.php` | `NOW()` | `CURRENT_TIMESTAMP` |
| `lib/auth.php` | `NOW() - INTERVAL 15 MINUTE` | `sqlMinutosAtras()` (`DATEADD` no SQL Server) |
| `lib/cartas.php` | `ORDER BY nota IS NULL` | `ORDER BY CASE WHEN nota IS NULL ...` |
| `admin/usuarios.php` | `senha_hash <> '' AS tem_senha` | `CASE WHEN ... END AS tem_senha` |

**Outros ajustes:**
- `lib/capas.php`: a pasta das capas vem de `UPLOADS_DIR` (no App Service: `/home/site/wwwroot/uploads`, que é persistente).
- `lib/auth.php`: com `CONFIAR_XFF=1`, o IP do visitante sai do fim do `X-Forwarded-For` (sem a porta). No App Service o `REMOTE_ADDR` é o balanceador da Azure, e sem isso todo mundo dividiria o mesmo bloqueio de força bruta.
- `health.php`: mostra `"banco": "sqlsrv"` ou `"mysql"`.

## O que mudou no SQL (MariaDB → T-SQL)

| MariaDB | SQL Server |
|---|---|
| `CREATE TABLE IF NOT EXISTS` | `IF OBJECT_ID(...) IS NULL CREATE TABLE` |
| `INT UNSIGNED AUTO_INCREMENT` | `INT IDENTITY(1,1)` |
| `VARCHAR`, `TEXT` (utf8mb4) | `NVARCHAR`, `NVARCHAR(MAX)`, textos com `N'...'` |
| `ENUM(...)` | `NVARCHAR` + `CHECK` |
| `TIMESTAMP ... ON UPDATE CURRENT_TIMESTAMP` | `DATETIME2(0)` + trigger `trg_jogos_atualizado` |
| `ADD COLUMN IF NOT EXISTS ... AFTER x` | `IF COL_LENGTH(...) IS NULL ALTER TABLE ADD` |
| `INSERT IGNORE` | `IF NOT EXISTS (...) INSERT` |
| `UNIQUE` em coluna que aceita vários NULL | índice único **filtrado** (`WHERE email_entra IS NOT NULL`) |

Duas pegadinhas que valem post:
1. O SQL Server compila o lote inteiro antes de rodar. Um `UPDATE` na coluna que o próprio arquivo acabou de criar falha com "Invalid column name". Por isso esses comandos ficam dentro de `EXEC(N'...')`.
2. No SQL Server, um `UNIQUE` comum aceita **um** NULL só. O MariaDB aceita vários. Sem o índice filtrado, o 2º usuário sem conta Entra daria erro.

Horários: no Azure SQL tudo fica em **UTC** (`SYSUTCDATETIME()`).

**Testado antes de subir:** SQL Server 2022 em container + a imagem oficial do App Service
(`mcr.microsoft.com/appsvc/php:8.3-fpm`, que já traz `pdo_sqlsrv`). Os scripts 001 a 008 rodaram
sem erro, e os que podem repetir (001, 006, 007 e 008) rodaram duas vezes. A exportação levou os dados com acento, aspas e emoji. As páginas públicas
saíram idênticas byte a byte nos dois bancos. No admin foram testados login, bloqueio após 5
erros, editar e criar jogo, bio, músicas e usuários.

---

# Passo a passo

Regras: tudo do Azure pelo **portal**. Comandos só nas VMs. Use a mesma região nas Partes A e C (no lab: **Central US**).

## Parte A: banco (Azure SQL Free)

- **A.1** Portal → Resource groups → Create → nome `RG-PROD`.
- **A.2** Portal → SQL databases → Create. No banner "Want to try Azure SQL Database for free?" clique **Apply offer**.
- **A.3** Basics: RG `RG-PROD`, Database name `free-sql-db-6206065` (nome sugerido pela oferta free), Server → Create new: nome `sqlsrvprodapp` (tem que ser único no mundo), Authentication = **Use SQL authentication**, admin `sqladmin` + senha forte (anote).
- **A.4** "Behavior when free limit reached" = **Auto-pause the database until next month**. Isso garante US$ 0,00.
- **A.5** Networking: Connectivity = Public endpoint. **Allow Azure services and resources to access this server = Yes** (o App Service F1 não entra em VNet). **Add current client IP address = Yes** (para o Query editor). → Review + create → Create.
- **A.6** Abrir o banco `free-sql-db-6206065` → **Query editor (preview)** → login `sqladmin`.

## Parte B: estrutura e dados

- **B.1** No Query editor, cole e rode **um arquivo por vez**, nesta ordem: `sql-azure/001` … `007` e depois `sql-azure/sempre/008_entra.sql`. Cada um deve terminar sem erro vermelho.
- **B.2** Na aba do **SRV-MGMT** (confira o prompt), dentro do repo:
  ```bash
  cd ~/devops-lab-azure
  git pull
  bash apps/dashgamer/sql-azure/tools/preparar_migracao.sh SRV-APP
  ```
  Deve terminar com `Pronto.` e criar `~/paas/dados-azure.sql` e `~/paas/dashgamer.zip`.
- **B.3** Pelo painel SFTP do MobaXterm, baixe os 2 arquivos de `~/paas/` para o PC.
- **B.4** Abra `dados-azure.sql` no Bloco de Notas, copie tudo, cole no Query editor e rode. A última linha mostra quantos jogos, músicas e usuários entraram.
- **B.5** Usuário só do app (o app não usa o admin do servidor). No Query editor:
  ```sql
  CREATE USER app_dashgamer WITH PASSWORD = 'TroqueEstaSenha#2026';
  ALTER ROLE db_datareader ADD MEMBER app_dashgamer;
  ALTER ROLE db_datawriter ADD MEMBER app_dashgamer;
  ```
  Esse é um "contained user": vive só dentro do banco `free-sql-db-6206065` e só lê e grava dados.

## Parte C: App Service (F1)

- **C.1** Portal → App Services → Create → **Web App**. RG `RG-PROD`, nome `dashgamer-<algo-seu>`, Publish = **Code**, Runtime stack = **PHP 8.3**, OS = **Linux**, mesma região do banco.
- **C.2** Pricing plan → Create new `ASP-DASHGAMER-F1` → Pricing plan = **Free F1**. → Review + create → Create.
- **C.3** No Web App → Settings → **Environment variables** → App settings → + Add (um por um) → Apply:

  | Nome | Valor |
  |---|---|
  | `DB_DRIVER` | `sqlsrv` |
  | `DB_HOST` | `sqlsrvprodapp.database.windows.net` |
  | `DB_NAME` | `free-sql-db-6206065` |
  | `DB_USER` | `app_dashgamer` |
  | `DB_PASS` | a senha do B.5 |
  | `UPLOADS_DIR` | `/home/site/wwwroot/uploads` |
  | `CONFIAR_XFF` | `1` |

- **C.4** Settings → Configuration → General settings: **HTTPS Only = On**. Save.

## Parte D: deploy

- **D.1** Web App → **Deployment Center** → Manual Deployment (Push) → **Publish files (new)** → arraste o `dashgamer.zip` do B.3.
- **D.2** Sempre publique o zip **com** a pasta `uploads/` dentro (o script já faz isso). Um zip sem ela apagaria as capas que vieram no deploy anterior.

## Parte E: validação e cold start

- **E.1** Abra `https://<Default domain do Web App>/health.php` (Overview do Web App; com "Secure unique default hostname" ligado o nome ganha sufixo e região, ex.: `gobirudo-dashgamer-xxxx.australiasoutheast-01.azurewebsites.net`). Esperado: `{"status":"ok","cartas":N,"php":"8.3.x","banco":"sqlsrv"}`.
- **E.2** Abra a home, Coleção, Wishlist, Dropados. As capas devem aparecer.
- **E.3** `/admin/` → login com o mesmo usuário e senha das VMs (os hashes vieram no B.4). Edite um jogo e confira.
- **E.4** Teste do cold start: deixe tudo parado por mais de 20 minutos e abra o `/health.php` de novo. A 1ª abertura pode levar de 20 a 60 s (o App Service acorda, depois o banco acorda). O `conexao.php` tenta 4 vezes antes de desistir. Se ainda assim der `banco indisponivel`, dê F5.
- **E.5** Banco → Overview → **Free amount remaining**: acompanhe o saldo de vCore-segundos do mês.

### Para continuar em US$ 0,00

- **Não** ligue Health check do App Service nem monitor externo batendo no `/health.php`. Cada acesso acorda o banco por pelo menos 15 minutos e gasta a cota.
- Feche o Query editor quando terminar (conexão aberta segura o banco acordado).
- Limites do F1: 60 min de CPU por dia, 1 GB de disco, sem Always On (o app dorme quando ninguém usa) e sem domínio próprio. O site fica no endereço `*.azurewebsites.net`.
- Login Entra: no PaaS o botão some (não existe `entra.php`). O login por usuário e senha funciona normal. Ideia para depois: App Service Authentication (Easy Auth).

### Destruir e refazer

Apagar o RG `RG-PROD` remove tudo (banco, servidor, plano e app). Para refazer, repita as Partes A a E: o código está no Git e os dados saem de novo do B.2.
