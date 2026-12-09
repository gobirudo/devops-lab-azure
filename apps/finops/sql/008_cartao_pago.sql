-- =====================================================================
-- 008_cartao_pago.sql = status Pago/Pendente da linha automatica
-- "Cartao (parte do Juan)" na pagina Contas, guardado por MES.
-- Roda em todo deploy: IF NOT EXISTS nao recria nem apaga nada.
-- =====================================================================
USE db_financas;

-- (instalacao nova ja nasce com usuario_id; banco antigo ganha no 009)
CREATE TABLE IF NOT EXISTS cartao_pago (
  usuario_id INT        NOT NULL DEFAULT 1,  -- dono (tabela usuarios)
  mes        CHAR(7)    NOT NULL,            -- ex.: 2026-12
  pago       TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = Pago, 0 = Pendente
  PRIMARY KEY (usuario_id, mes)
);
