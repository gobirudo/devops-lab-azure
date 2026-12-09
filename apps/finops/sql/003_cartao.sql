-- Itens da fatura do cartao de credito (a conferencia que a Vivian le em voz alta)
-- IF NOT EXISTS: o site.yml roda todos os .sql toda vez, entao nao pode dar erro
-- se a tabela ja existir.
CREATE TABLE IF NOT EXISTS itens_cartao (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  mes       CHAR(7) NOT NULL,                          -- mes da fatura, ex.: "2026-12"
  grupo     VARCHAR(50) NOT NULL,                      -- ex.: "Gastos fixos", "Saude"
  descricao VARCHAR(100) NOT NULL,                     -- ex.: "TIM", "Shopee"
  pessoa    ENUM('Juan','Vivian','Tia Paula') NOT NULL, -- de quem e o gasto
  parcela   VARCHAR(10) NOT NULL DEFAULT '',           -- texto livre, ex.: "3/10" (so para saber o numero)
  valor     DECIMAL(10,2) NOT NULL,                    -- valor do item na fatura
  conferido BOOLEAN NOT NULL DEFAULT 0,                -- 1 = ja conferido na leitura
  INDEX (mes)                                          -- acelera o filtro por mes
);
