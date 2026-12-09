-- =====================================================================
-- 009_usuarios.sql = VARIOS USUARIOS, cada um com a propria area
-- - Tabela usuarios (login, senha em hash, tipo admin/usuario, tema)
-- - Coluna usuario_id nas tabelas de dados (quem e o dono da linha)
-- - Tudo que ja existe fica com o usuario 1 = juan (DEFAULT 1)
-- Roda em todo deploy: IF NOT EXISTS / INSERT IGNORE nao duplicam nada.
-- =====================================================================
USE db_financas;

CREATE TABLE IF NOT EXISTS usuarios (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  usuario    VARCHAR(40)  NOT NULL UNIQUE,              -- nome de login
  senha_hash VARCHAR(255) NOT NULL DEFAULT '',          -- vazio no juan = usa o cofre (Ansible)
  tipo       ENUM('admin', 'usuario') NOT NULL DEFAULT 'usuario',
  tema       VARCHAR(20)  NOT NULL DEFAULT 'banco',     -- tema salvo de cada um
  criado_em  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- O dono do sistema (id 1). Senha continua a do cofre ate trocar no Admin.
INSERT IGNORE INTO usuarios (id, usuario, tipo) VALUES (1, 'juan', 'admin');

-- Dono de cada linha. DEFAULT 1 = os dados antigos ficam com o juan.
ALTER TABLE lancamentos  ADD COLUMN IF NOT EXISTS usuario_id INT NOT NULL DEFAULT 1;
ALTER TABLE itens_cartao ADD COLUMN IF NOT EXISTS usuario_id INT NOT NULL DEFAULT 1;
ALTER TABLE cartao_pago  ADD COLUMN IF NOT EXISTS usuario_id INT NOT NULL DEFAULT 1;

-- Indices: as buscas sempre filtram pelo dono
ALTER TABLE lancamentos  ADD INDEX IF NOT EXISTS idx_usuario (usuario_id, data);
ALTER TABLE itens_cartao ADD INDEX IF NOT EXISTS idx_usuario (usuario_id, mes);

-- cartao_pago: antes a chave era so o mes; agora e (dono, mes).
-- Refazer a chave toda vez e seguro (mesmo resultado).
ALTER TABLE cartao_pago DROP PRIMARY KEY, ADD PRIMARY KEY (usuario_id, mes);
