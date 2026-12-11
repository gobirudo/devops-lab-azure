-- =====================================================================
-- sempre/008_entra.sql = LOGIN DO ADMIN COM CONTA ENTRA (Microsoft)
-- Pasta "sempre": roda em TODO deploy (os .sql da raiz rodam so 1 vez,
-- por causa do carimbo). Por isso aqui so entra coisa idempotente.
-- Coluna email_entra: qual conta Entra (e-mail/UPN) e de qual usuario.
-- - NULL = esse usuario so entra com usuario e senha
-- - UNIQUE = uma conta Entra so pode ser de UM usuario
-- Ninguem e criado sozinho: liga no Admin > Usuarios (ou UPDATE).
-- =====================================================================
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS email_entra VARCHAR(255) NULL DEFAULT NULL;
ALTER TABLE usuarios ADD UNIQUE INDEX IF NOT EXISTS uq_email_entra (email_entra);
