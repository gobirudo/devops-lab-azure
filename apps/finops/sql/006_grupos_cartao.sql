-- Grupos (secoes) da fatura do cartao, com a ORDEM em que aparecem na tela.
-- A ordem vale para todos os meses e muda pelas setinhas na faixa do grupo.
-- IF NOT EXISTS / INSERT IGNORE: pode rodar varias vezes sem estragar.
CREATE TABLE IF NOT EXISTS grupos_cartao (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  nome  VARCHAR(50) NOT NULL UNIQUE,   -- ex.: "Gastos fixos" (UNIQUE = nao repete)
  ordem INT NOT NULL DEFAULT 0          -- 1 = primeiro na tela
);

-- Grupos iniciais (se ja existirem, o IGNORE pula e mantem a ordem que ele escolheu)
INSERT IGNORE INTO grupos_cartao (nome, ordem) VALUES
  ('Anuidade/Mensalidade', 1),
  ('Gastos fixos',         2),
  ('Saúde',                3),
  ('Gastos extras',        4),
  ('Educação',             5);
