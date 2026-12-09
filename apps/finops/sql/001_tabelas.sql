-- Categorias: a lista de tipos de gasto/entrada (Mercado, Salario...)
CREATE TABLE IF NOT EXISTS categorias (
  id   INT AUTO_INCREMENT PRIMARY KEY,   -- numero unico, o banco gera sozinho
  nome VARCHAR(50) NOT NULL UNIQUE       -- nome da categoria, sem repetir
);

-- Lancamentos: cada linha e um gasto ou uma entrada (igual linha do Excel)
CREATE TABLE IF NOT EXISTS lancamentos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  data         DATE NOT NULL,                     -- dia do gasto
  descricao    VARCHAR(100) NOT NULL,             -- ex.: "Mercado Angeloni"
  valor        DECIMAL(10,2) NOT NULL,            -- ex.: 152.90 (centavos certinhos)
  tipo         ENUM('saida','entrada') NOT NULL,  -- saiu ou entrou dinheiro
  categoria_id INT NOT NULL,
  pago         BOOLEAN NOT NULL DEFAULT 0,        -- o "PG" da planilha: 1 = pago, 0 = falta pagar                      -- qual categoria (liga na tabela de cima)
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);
