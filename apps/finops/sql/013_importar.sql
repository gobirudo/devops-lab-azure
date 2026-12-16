-- =====================================================================
-- 013_importar.sql = IMPORTAR FATURA E CONTA DE LUZ (por IA)
-- Duas tabelas novas. Roda em todo deploy: IF NOT EXISTS nao duplica.
--
-- importacoes = "carimbo" de cada arquivo ja importado. Guarda a
--               impressao digital (hash SHA-256) do arquivo: se subir
--               o MESMO arquivo de novo, a tela avisa "ja importado".
-- consumo_luz = um registro por mes da conta de luz (kWh e valor),
--               para o grafico mensal e o alerta "acima da media".
-- =====================================================================
USE db_financas;

CREATE TABLE IF NOT EXISTS importacoes (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id   INT          NOT NULL,                  -- dono (tabela usuarios)
  hash         CHAR(64)     NOT NULL,                  -- SHA-256 do arquivo (64 letras/numeros)
  tipo         ENUM('fatura', 'luz') NOT NULL,         -- que documento era
  nome_arquivo VARCHAR(150) NOT NULL DEFAULT '',       -- nome original, so para mostrar
  linhas       INT          NOT NULL DEFAULT 0,        -- quantas linhas foram gravadas
  criado_em    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY arquivo_unico (usuario_id, hash)          -- mesmo arquivo = 1 carimbo so
);

CREATE TABLE IF NOT EXISTS consumo_luz (
  usuario_id  INT           NOT NULL,                  -- dono
  mes         CHAR(7)       NOT NULL,                  -- mes de referencia, ex.: "2026-12"
  vencimento  DATE          NULL,                      -- dia de pagar
  valor       DECIMAL(10,2) NOT NULL DEFAULT 0,        -- valor da conta
  kwh         INT           NOT NULL DEFAULT 0,        -- consumo do mes em kWh
  PRIMARY KEY (usuario_id, mes)                        -- 1 linha por mes: reimportar so atualiza
);
