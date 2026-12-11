-- =====================================================================
-- 012_entra.sql = LOGIN COM CONTA ENTRA (Microsoft)
-- Coluna email_entra: qual conta Entra (e-mail/UPN) e de qual usuario.
-- - NULL = esse usuario nao entra pelo Entra (so usuario e senha)
-- - UNIQUE = uma conta Entra so pode ser de UM usuario
-- Ninguem e criado sozinho: o admin liga a conta no Admin (ou UPDATE).
-- Roda em todo deploy sem estragar nada (IF NOT EXISTS).
-- =====================================================================
USE db_financas;

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS email_entra VARCHAR(255) NULL DEFAULT NULL;
ALTER TABLE usuarios ADD UNIQUE INDEX IF NOT EXISTS uq_email_entra (email_entra);
