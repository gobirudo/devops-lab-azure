-- Categoria "Investimento": lancar em Contas quanto foi investido no mes
-- (ex.: sobrou 900, investiu 500 -> lancamento de saida de 500 em Investimento).
-- No Painel ela NAO conta como gasto: entra na economia, igual o "Guardar".
-- INSERT IGNORE: se ja existir, nao duplica (pode rodar varias vezes)
INSERT IGNORE INTO categorias (nome) VALUES ('Investimento');
