-- =====================================================================
-- 006 (versao Azure SQL / T-SQL): wishlist, hype, progresso, video, bio,
-- musicas e login do admin. Pode rodar mais de uma vez sem quebrar.
-- O que mudou do MariaDB (sql/006):
--   ALTER ... MODIFY ENUM     -> troca a CHECK constraint ck_jogos_status
--   ADD COLUMN IF NOT EXISTS  -> IF COL_LENGTH(...) IS NULL ALTER TABLE ADD
--   AFTER coluna              -> some (SQL Server sempre poe a coluna no fim)
--   INSERT IGNORE             -> IF NOT EXISTS (...) INSERT
--   UPDATE em coluna recem-criada vai dentro de EXEC(...): o SQL Server
--   compila o lote inteiro antes de rodar e ainda "nao conhece" a coluna.
-- =====================================================================

-- 1) "na_fila" vira "wishlist": aceita os dois, converte, depois remove o antigo
ALTER TABLE dbo.jogos DROP CONSTRAINT IF EXISTS ck_jogos_status;
ALTER TABLE dbo.jogos ADD CONSTRAINT ck_jogos_status
    CHECK (status IN (N'zerado', N'jogando', N'dropado', N'na_fila', N'wishlist'));
UPDATE dbo.jogos SET status = N'wishlist' WHERE status = N'na_fila';
ALTER TABLE dbo.jogos DROP CONSTRAINT ck_jogos_status;
ALTER TABLE dbo.jogos ADD CONSTRAINT ck_jogos_status
    CHECK (status IN (N'zerado', N'jogando', N'dropado', N'wishlist'));

-- 2) Campos novos
IF COL_LENGTH(N'dbo.jogos', N'hype')       IS NULL ALTER TABLE dbo.jogos ADD hype       TINYINT       NULL;
IF COL_LENGTH(N'dbo.jogos', N'progresso')  IS NULL ALTER TABLE dbo.jogos ADD progresso  TINYINT       NULL;
IF COL_LENGTH(N'dbo.jogos', N'link_video') IS NULL ALTER TABLE dbo.jogos ADD link_video NVARCHAR(255) NULL;

EXEC(N'
UPDATE dbo.jogos SET hype = 5 WHERE nome = N''God of War Ragnarök'';
UPDATE dbo.jogos SET hype = 4 WHERE nome = N''Golden Sun'';
UPDATE dbo.jogos SET hype = 3 WHERE nome = N''Lufia: The Ruins of Lore'';
UPDATE dbo.jogos SET progresso = 60 WHERE nome = N''The Legend of Zelda: Twilight Princess'';
');

-- 3) Bio (uma linha so, id = 1)
IF OBJECT_ID(N'dbo.perfil', N'U') IS NULL
CREATE TABLE dbo.perfil (
    id        TINYINT        PRIMARY KEY,
    nome      NVARCHAR(80)   NOT NULL,
    cargo     NVARCHAR(120)  NOT NULL,
    bio       NVARCHAR(MAX)  NULL,
    tags      NVARCHAR(255)  NULL,
    linkedin  NVARCHAR(255)  NULL,
    github    NVARCHAR(255)  NULL
);

IF NOT EXISTS (SELECT 1 FROM dbo.perfil WHERE id = 1)
INSERT INTO dbo.perfil (id, nome, cargo, bio, tags) VALUES (
    1, N'Juan', N'Infra · DevOps · Colecionador',
    N'Cresci no SNES e no PS1. Hoje automatizo servidores de dia e zero JRPG de noite. Este site é meu lab: Git, Jenkins, Ansible e AWS servindo minhas cartas.',
    N'AZ-104,AZ-500,Linux,Ansible,Docker,JRPG'
);

-- 4) Playlist do player (videos do YouTube)
IF OBJECT_ID(N'dbo.musicas', N'U') IS NULL
CREATE TABLE dbo.musicas (
    id          INT IDENTITY(1,1) PRIMARY KEY,
    titulo      NVARCHAR(120) NOT NULL,
    jogo        NVARCHAR(120) NULL,
    youtube_id  CHAR(11)      NOT NULL,
    ordem       SMALLINT      NOT NULL CONSTRAINT df_musicas_ordem DEFAULT 0,
    criado_em   DATETIME2(0)  NOT NULL CONSTRAINT df_musicas_criado DEFAULT SYSUTCDATETIME()
);

-- 5) Login do admin: senha so como hash; tentativas para frear forca bruta
IF OBJECT_ID(N'dbo.usuarios', N'U') IS NULL
CREATE TABLE dbo.usuarios (
    id            INT IDENTITY(1,1) PRIMARY KEY,
    usuario       NVARCHAR(40)  NOT NULL CONSTRAINT uq_usuarios_usuario UNIQUE,
    senha_hash    NVARCHAR(255) NOT NULL,
    ultimo_login  DATETIME2(0)  NULL,
    criado_em     DATETIME2(0)  NOT NULL CONSTRAINT df_usuarios_criado DEFAULT SYSUTCDATETIME()
);

IF OBJECT_ID(N'dbo.login_tentativas', N'U') IS NULL
CREATE TABLE dbo.login_tentativas (
    id         INT IDENTITY(1,1) PRIMARY KEY,
    ip         NVARCHAR(45) NOT NULL,
    criado_em  DATETIME2(0) NOT NULL CONSTRAINT df_tentativas_criado DEFAULT SYSUTCDATETIME()
);

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'idx_ip_data' AND object_id = OBJECT_ID(N'dbo.login_tentativas'))
    CREATE INDEX idx_ip_data ON dbo.login_tentativas (ip, criado_em);

SELECT status, COUNT(*) AS qtd FROM dbo.jogos GROUP BY status;
