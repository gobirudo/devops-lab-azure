-- =====================================================================
-- sempre/008_entra.sql (versao Azure SQL / T-SQL) = coluna do login Entra
-- Idempotente (pode rodar em todo deploy).
-- O que mudou do MariaDB (sql/sempre/008):
--   ADD COLUMN IF NOT EXISTS   -> IF COL_LENGTH(...) IS NULL
--   UNIQUE INDEX IF NOT EXISTS -> indice unico FILTRADO (WHERE email_entra IS NOT NULL)
--   PEGADINHA: no SQL Server um UNIQUE comum aceita so UM NULL na coluna inteira.
--   No MariaDB aceita varios. Sem o filtro, o 2o usuario sem conta Entra daria erro.
-- =====================================================================
-- Indice filtrado exige QUOTED_IDENTIFIER ON (o Query editor do portal ja usa ON; o sqlcmd nao)
SET QUOTED_IDENTIFIER ON;

IF COL_LENGTH(N'dbo.usuarios', N'email_entra') IS NULL
    ALTER TABLE dbo.usuarios ADD email_entra NVARCHAR(255) NULL;

IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'uq_email_entra' AND object_id = OBJECT_ID(N'dbo.usuarios'))
    EXEC(N'CREATE UNIQUE INDEX uq_email_entra ON dbo.usuarios (email_entra) WHERE email_entra IS NOT NULL');
