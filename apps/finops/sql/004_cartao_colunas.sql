-- Conferencia do cartao IGUAL A PLANILHA: uma linha por item, com uma coluna
-- de valor para cada pessoa (Juan | Vivian | Tia Paula).
-- "Juan/Vivian" = item dividido (metade de cada) numa linha so.
-- Tudo aqui pode rodar varias vezes sem estragar (o site.yml roda sempre):

-- 1) Aceita a pessoa "Juan/Vivian" (MODIFY reescreve a coluna, igual toda vez)
-- (O antigo MODIFY pessoa ENUM(...) saiu daqui: desde o 010 a coluna
--  pessoa guarda o NUMERO da pessoa ('1', '2', '3', '1/2') e os nomes
--  ficam na tabela pessoas_cartao. Rodar o ENUM de novo quebraria isso.)

-- 2) Colunas de valor por pessoa. IF NOT EXISTS = so cria na primeira vez
--    (a coluna "valor" continua sendo o total da linha)
ALTER TABLE itens_cartao
  ADD COLUMN IF NOT EXISTS valor_juan   DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER valor,
  ADD COLUMN IF NOT EXISTS valor_vivian DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER valor_juan,
  ADD COLUMN IF NOT EXISTS valor_tia    DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER valor_vivian;

-- 3) Itens antigos (antes destas colunas): copia o valor para a coluna do dono.
--    So mexe em linha que ainda esta com as 3 colunas zeradas.
UPDATE itens_cartao SET valor_juan = valor
 WHERE pessoa = 'Juan' AND valor_juan = 0 AND valor_vivian = 0 AND valor_tia = 0;
UPDATE itens_cartao SET valor_vivian = valor
 WHERE pessoa = 'Vivian' AND valor_juan = 0 AND valor_vivian = 0 AND valor_tia = 0;
UPDATE itens_cartao SET valor_tia = valor
 WHERE pessoa = 'Tia Paula' AND valor_juan = 0 AND valor_vivian = 0 AND valor_tia = 0;
