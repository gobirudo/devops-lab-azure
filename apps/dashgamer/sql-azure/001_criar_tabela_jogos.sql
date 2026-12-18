-- =====================================================================
-- 001 (versao Azure SQL / T-SQL) = tabela principal "jogos"
-- O que mudou do MariaDB (sql/001) para o SQL Server:
--   CREATE TABLE IF NOT EXISTS  -> IF OBJECT_ID(...) IS NULL CREATE TABLE
--   INT UNSIGNED AUTO_INCREMENT -> INT IDENTITY(1,1)  (SQL Server nao tem UNSIGNED)
--   VARCHAR / TEXT              -> NVARCHAR / NVARCHAR(MAX) (Unicode = acentos e emoji)
--   ENUM(...)                   -> NVARCHAR + CHECK (SQL Server nao tem ENUM)
--   TIMESTAMP                   -> DATETIME2(0) DEFAULT SYSUTCDATETIME() (hora UTC)
--   ON UPDATE CURRENT_TIMESTAMP -> TRIGGER (SQL Server nao tem ON UPDATE na coluna)
--   INDEX dentro do CREATE      -> CREATE INDEX separado
--   ENGINE / CHARSET / COLLATE  -> some (o Azure SQL ja cuida disso)
-- Pode rodar 2x sem quebrar.
-- =====================================================================
IF OBJECT_ID(N'dbo.jogos', N'U') IS NULL
CREATE TABLE dbo.jogos (
    id                INT IDENTITY(1,1) PRIMARY KEY,
    nome              NVARCHAR(120) NOT NULL,
    franquia          NVARCHAR(80)  NULL,
    plataforma        NVARCHAR(40)  NOT NULL,
    genero            NVARCHAR(40)  NOT NULL,
    nota              DECIMAL(3,1)  NULL,
    vezes_zerado      TINYINT       NOT NULL CONSTRAINT df_jogos_vezes DEFAULT 0,  -- TINYINT do SQL Server ja e 0..255
    ultimo_ano_jogado SMALLINT      NULL,
    status            NVARCHAR(10)  NOT NULL CONSTRAINT df_jogos_status DEFAULT N'zerado'
                      CONSTRAINT ck_jogos_status CHECK (status IN (N'zerado', N'jogando', N'dropado', N'na_fila')),
    comentario        NVARCHAR(MAX) NULL,
    imagem            NVARCHAR(255) NULL,
    criado_em         DATETIME2(0)  NOT NULL CONSTRAINT df_jogos_criado DEFAULT SYSUTCDATETIME(),
    atualizado_em     DATETIME2(0)  NOT NULL CONSTRAINT df_jogos_atualizado DEFAULT SYSUTCDATETIME(),
    CONSTRAINT chk_nota CHECK (nota IS NULL OR nota BETWEEN 0 AND 11)
);

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'idx_nota' AND object_id = OBJECT_ID(N'dbo.jogos'))
    CREATE INDEX idx_nota ON dbo.jogos (nota);

-- Substituto do "ON UPDATE CURRENT_TIMESTAMP": toda vez que uma linha muda,
-- o trigger carimba atualizado_em. EXEC(...) porque CREATE TRIGGER precisa
-- ser o unico comando do lote (assim o arquivo roda inteiro de uma vez).
EXEC(N'
CREATE OR ALTER TRIGGER dbo.trg_jogos_atualizado ON dbo.jogos AFTER UPDATE AS
BEGIN
    SET NOCOUNT ON;
    IF TRIGGER_NESTLEVEL() > 1 RETURN;  -- evita o trigger disparar ele mesmo
    UPDATE j SET atualizado_em = SYSUTCDATETIME()
    FROM dbo.jogos j JOIN inserted i ON i.id = j.id;
END');
