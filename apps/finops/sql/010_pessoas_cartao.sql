-- =====================================================================
-- 010_pessoas_cartao.sql = PESSOAS DO CARTAO POR USUARIO (nomes editaveis)
-- Antes: Juan / Vivian / Tia Paula fixos no codigo.
-- Agora: cada usuario tem ate 3 pessoas (vagas 1, 2 e 3) com o nome que quiser.
--   vaga 1 = o dono da conta (a parte dele entra na pagina Contas)
--   vaga 2 = quem divide com ele (libera o botao "Ambos" e o quadro do PIX)
--   vaga 3 = alguem para cobrar depois
-- Cada vaga continua usando a mesma coluna de valor de antes:
--   vaga 1 = valor_juan | vaga 2 = valor_vivian | vaga 3 = valor_tia
-- Roda em todo deploy: IF NOT EXISTS / INSERT IGNORE / UPDATE so nos nomes antigos.
-- =====================================================================
USE db_financas;

CREATE TABLE IF NOT EXISTS pessoas_cartao (
  usuario_id INT         NOT NULL,             -- dono (tabela usuarios)
  vaga       TINYINT     NOT NULL,             -- 1, 2 ou 3
  nome       VARCHAR(30) NOT NULL,             -- nome que aparece na tela
  PRIMARY KEY (usuario_id, vaga)
);

-- O juan (usuario 1) comeca com os nomes de sempre (depois edita na tela)
INSERT IGNORE INTO pessoas_cartao (usuario_id, vaga, nome) VALUES
  (1, 1, 'Juan'), (1, 2, 'Vivian'), (1, 3, 'Tia Paula');

-- Coluna pessoa vira texto (antes era ENUM so com os nomes antigos).
-- 30 letras: cabem os nomes antigos ('Juan/Vivian' = 11) ate o UPDATE
-- de baixo trocar pelo numero. Rodar de novo nao muda nada.
ALTER TABLE itens_cartao MODIFY pessoa VARCHAR(30) NOT NULL DEFAULT '1';

-- Troca os nomes antigos pelo numero da vaga (so acha linha na 1a vez)
UPDATE itens_cartao
   SET pessoa = CASE pessoa
                  WHEN 'Juan'        THEN '1'
                  WHEN 'Vivian'      THEN '2'
                  WHEN 'Tia Paula'   THEN '3'
                  WHEN 'Juan/Vivian' THEN '1/2'
                END
 WHERE pessoa IN ('Juan', 'Vivian', 'Tia Paula', 'Juan/Vivian');
