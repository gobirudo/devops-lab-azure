-- Categorias iniciais, iguais as linhas da planilha do Juan
-- INSERT IGNORE: se ja existir, nao duplica (pode rodar varias vezes)

-- Renomes (05/12): "Ing Juan" virou "Estudo" e "Salario" ganhou acento.
-- UPDATE mantem o MESMO id, entao os lancamentos continuam ligados.
-- Roda ANTES do INSERT para nao criar categoria nova com o nome novo.
-- IGNORE: se o nome novo ja existir, nao da erro (so pula).
-- X'...' = "Salário" escrito em bytes utf8mb4: o acento sai certo
-- qualquer que seja o charset do cliente mariadb.
UPDATE IGNORE categorias SET nome = 'Estudo' WHERE nome = 'Ing Juan';
UPDATE IGNORE categorias SET nome = _utf8mb4 X'53616CC3A172696F' WHERE nome = 'Salario';

INSERT IGNORE INTO categorias (nome) VALUES
  ('Aluguel'),
  ('Luz'),
  ('Cartao'),
  ('Estudo'),
  ('Extra'),
  ('Guardar'),
  (_utf8mb4 X'53616CC3A172696F');

-- Categorias novas (11/12): contas que se repetem todo mes.
-- Mesma regra: INSERT IGNORE, se ja existir nao duplica.
-- X'C381677561' = "Água" e X'5361C3BA6465' = "Saúde" (acento em bytes).
INSERT IGNORE INTO categorias (nome) VALUES
  ('Internet'),
  (_utf8mb4 X'C381677561'),
  ('Mercado'),
  ('Transporte'),
  (_utf8mb4 X'5361C3BA6465'),
  ('Assinaturas');
