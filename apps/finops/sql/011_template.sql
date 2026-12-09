-- =====================================================================
-- 011_template.sql = USUARIO DE DEMONSTRACAO "template" (dados ficticios)
-- Para mostrar o sistema (entrevista): 12 meses de 2026 ja preenchidos,
-- Contas + Cartao com parcelas, 3 pessoas ficticias (Alex, Bia, Carlos).
-- NADA aqui e dado real. So mexe no usuario "template".
--
-- Roda em todo deploy sem duplicar:
--   - o usuario e as pessoas usam INSERT IGNORE
--   - os dados so entram se o template NAO tiver nenhum lancamento e
--     nenhum item de cartao (variavel @popular)
-- Senha: nasce VAZIA = ninguem entra. Defina no Admin (Nova senha > Trocar).
-- (Arquivo gerado por script: valores fixos, nao muda de um deploy pro outro.)
-- =====================================================================
USE db_financas;

INSERT IGNORE INTO usuarios (usuario, tipo, tema) VALUES ('template', 'usuario', 'tech');
SET @t = (SELECT id FROM usuarios WHERE usuario = 'template');

-- Pessoas do cartao (vaga 1 = o dono da conta)
INSERT IGNORE INTO pessoas_cartao (usuario_id, vaga, nome) VALUES
  (@t, 1, 'Alex'), (@t, 2, 'Bia'), (@t, 3, 'Carlos');

-- 1 = template sem nenhum dado ainda -> pode preencher
SET @popular = (SELECT COUNT(*) FROM lancamentos  WHERE usuario_id = @t) = 0
           AND (SELECT COUNT(*) FROM itens_cartao WHERE usuario_id = @t) = 0;

-- CONTAS: data, descricao, valor, tipo, categoria (pelo nome), pago, ordem
INSERT INTO lancamentos (data, descricao, valor, tipo, categoria_id, pago, ordem, usuario_id)
SELECT x.d, x.descr, x.v, x.tipo, c.id, x.pg, x.ordem, @t
  FROM (
  SELECT '2026-01-05' AS d,'Salario' AS descr,6800.00 AS v,'entrada' AS tipo,'Salario' AS cat,1 AS pg,1 AS ordem
  UNION ALL SELECT '2026-01-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-01-10','Luz',271.33,'saida','Luz',1,3
  UNION ALL SELECT '2026-01-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-01-08','Mercado do mes',1009.26,'saida','Extra',1,5
  UNION ALL SELECT '2026-01-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-01-20','Combustivel',280.18,'saida','Extra',1,7
  UNION ALL SELECT '2026-01-06','Reserva de emergencia',300.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-01-06','Tesouro Selic',1200.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-02-05','Salario',6800.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-02-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-02-10','Luz',264.06,'saida','Luz',1,3
  UNION ALL SELECT '2026-02-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-02-08','Mercado do mes',1010.60,'saida','Extra',1,5
  UNION ALL SELECT '2026-02-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-02-20','Combustivel',278.76,'saida','Extra',1,7
  UNION ALL SELECT '2026-02-06','Reserva de emergencia',500.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-02-06','Tesouro Selic',500.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-03-05','Salario',6800.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-03-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-03-10','Luz',184.56,'saida','Luz',1,3
  UNION ALL SELECT '2026-03-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-03-08','Mercado do mes',987.11,'saida','Extra',1,5
  UNION ALL SELECT '2026-03-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-03-20','Combustivel',292.09,'saida','Extra',1,7
  UNION ALL SELECT '2026-03-06','Reserva de emergencia',300.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-03-06','Tesouro Selic',600.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-04-05','Salario',6800.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-04-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-04-10','Luz',213.78,'saida','Luz',1,3
  UNION ALL SELECT '2026-04-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-04-08','Mercado do mes',1141.77,'saida','Extra',1,5
  UNION ALL SELECT '2026-04-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-04-20','Combustivel',363.23,'saida','Extra',1,7
  UNION ALL SELECT '2026-04-22','Manutencao do carro',829.28,'saida','Extra',1,8
  UNION ALL SELECT '2026-04-06','Reserva de emergencia',300.00,'saida','Guardar',1,9
  UNION ALL SELECT '2026-04-06','Tesouro Selic',600.00,'saida','Investimento',1,10
  UNION ALL SELECT '2026-05-05','Salario',6800.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-05-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-05-10','Luz',183.05,'saida','Luz',1,3
  UNION ALL SELECT '2026-05-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-05-08','Mercado do mes',1301.98,'saida','Extra',1,5
  UNION ALL SELECT '2026-05-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-05-20','Combustivel',311.89,'saida','Extra',1,7
  UNION ALL SELECT '2026-05-06','Reserva de emergencia',400.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-05-06','Tesouro Selic',600.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-06-05','Salario',6800.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-06-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-06-10','Luz',219.67,'saida','Luz',1,3
  UNION ALL SELECT '2026-06-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-06-08','Mercado do mes',885.40,'saida','Extra',1,5
  UNION ALL SELECT '2026-06-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-06-20','Combustivel',369.73,'saida','Extra',1,7
  UNION ALL SELECT '2026-06-06','Reserva de emergencia',800.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-06-06','Tesouro Selic',700.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-07-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-07-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-07-10','Luz',202.06,'saida','Luz',1,3
  UNION ALL SELECT '2026-07-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-07-08','Mercado do mes',880.27,'saida','Extra',1,5
  UNION ALL SELECT '2026-07-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-07-20','Combustivel',298.35,'saida','Extra',1,7
  UNION ALL SELECT '2026-07-06','Reserva de emergencia',300.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-07-06','Tesouro Selic',500.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-08-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-08-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-08-10','Luz',194.30,'saida','Luz',1,3
  UNION ALL SELECT '2026-08-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-08-08','Mercado do mes',1333.25,'saida','Extra',1,5
  UNION ALL SELECT '2026-08-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-08-20','Combustivel',407.20,'saida','Extra',1,7
  UNION ALL SELECT '2026-08-06','Reserva de emergencia',400.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-08-06','Tesouro Selic',1200.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-09-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-09-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-09-10','Luz',164.97,'saida','Luz',1,3
  UNION ALL SELECT '2026-09-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-09-08','Mercado do mes',1194.42,'saida','Extra',1,5
  UNION ALL SELECT '2026-09-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-09-20','Combustivel',278.56,'saida','Extra',1,7
  UNION ALL SELECT '2026-09-22','Manutencao do carro',509.54,'saida','Extra',1,8
  UNION ALL SELECT '2026-09-06','Reserva de emergencia',800.00,'saida','Guardar',1,9
  UNION ALL SELECT '2026-09-06','Tesouro Selic',1000.00,'saida','Investimento',1,10
  UNION ALL SELECT '2026-10-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-10-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-10-10','Luz',208.15,'saida','Luz',1,3
  UNION ALL SELECT '2026-10-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-10-08','Mercado do mes',931.36,'saida','Extra',1,5
  UNION ALL SELECT '2026-10-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-10-20','Combustivel',274.49,'saida','Extra',1,7
  UNION ALL SELECT '2026-10-06','Reserva de emergencia',800.00,'saida','Guardar',1,8
  UNION ALL SELECT '2026-10-06','Tesouro Selic',800.00,'saida','Investimento',1,9
  UNION ALL SELECT '2026-11-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-11-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-11-10','Luz',216.66,'saida','Luz',1,3
  UNION ALL SELECT '2026-11-12','Internet fibra',119.90,'saida','Extra',1,4
  UNION ALL SELECT '2026-11-08','Mercado do mes',957.38,'saida','Extra',1,5
  UNION ALL SELECT '2026-11-15','Academia',109.90,'saida','Extra',1,6
  UNION ALL SELECT '2026-11-20','Combustivel',240.39,'saida','Extra',1,7
  UNION ALL SELECT '2026-11-25','Presentes de fim de ano',640.00,'saida','Extra',1,8
  UNION ALL SELECT '2026-11-06','Reserva de emergencia',600.00,'saida','Guardar',1,9
  UNION ALL SELECT '2026-11-06','Tesouro Selic',300.00,'saida','Investimento',1,10
  UNION ALL SELECT '2026-12-05','Salario',7300.00,'entrada','Salario',1,1
  UNION ALL SELECT '2026-12-05','Aluguel',1850.00,'saida','Aluguel',1,2
  UNION ALL SELECT '2026-12-10','Luz',270.28,'saida','Luz',0,3
  UNION ALL SELECT '2026-12-12','Internet fibra',119.90,'saida','Extra',0,4
  UNION ALL SELECT '2026-12-08','Mercado do mes',1197.35,'saida','Extra',1,5
  UNION ALL SELECT '2026-12-15','Academia',109.90,'saida','Extra',0,6
  UNION ALL SELECT '2026-12-20','Combustivel',282.34,'saida','Extra',1,7
  UNION ALL SELECT '2026-12-06','Reserva de emergencia',300.00,'saida','Guardar',0,8
  UNION ALL SELECT '2026-12-06','Tesouro Selic',1000.00,'saida','Investimento',0,9
  ) x
  JOIN categorias c ON c.nome = x.cat
 WHERE @popular = 1;

-- CARTAO: mes, grupo, descricao, pessoa (vaga), parcela, valor, valor por vaga, conferido, ordem
INSERT INTO itens_cartao (mes, grupo, descricao, pessoa, parcela, valor, valor_juan, valor_vivian, valor_tia, conferido, ordem, usuario_id)
SELECT x.*, @t
  FROM (
  SELECT '2026-01' AS mes,'Anuidade/Mensalidade' AS grupo,'Netflix' AS descr,'1/2' AS pessoa,'' AS parcela,55.90 AS valor,27.95 AS v1,27.95 AS v2,0.00 AS v3,1 AS conf,1 AS ordem
  UNION ALL SELECT '2026-01','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-01','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-01','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-01','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-01','Saúde','Farmacia','1','',52.17,52.17,0.00,0.00,1,6
  UNION ALL SELECT '2026-01','Gastos extras','iFood','2','',31.24,0.00,31.24,0.00,1,7
  UNION ALL SELECT '2026-01','Gastos extras','Pet shop','2','',193.26,0.00,193.26,0.00,1,8
  UNION ALL SELECT '2026-01','Gastos extras','Amazon','3','',153.06,0.00,0.00,153.06,1,9
  UNION ALL SELECT '2026-01','Gastos extras','Padaria','2','',130.56,0.00,130.56,0.00,1,10
  UNION ALL SELECT '2026-01','Gastos extras','Restaurante','1/2','',215.22,107.61,107.61,0.00,1,11
  UNION ALL SELECT '2026-01','Gastos extras','Uber','1','',203.32,203.32,0.00,0.00,1,12
  UNION ALL SELECT '2026-02','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-02','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-02','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-02','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-02','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-02','Saúde','Farmacia','2','',90.26,0.00,90.26,0.00,1,6
  UNION ALL SELECT '2026-02','Gastos extras','Pet shop','2','',54.33,0.00,54.33,0.00,1,7
  UNION ALL SELECT '2026-02','Gastos extras','Uber','1','',43.52,43.52,0.00,0.00,1,8
  UNION ALL SELECT '2026-02','Gastos extras','iFood','1/2','',219.91,109.96,109.95,0.00,1,9
  UNION ALL SELECT '2026-02','Gastos extras','Cinema','2','',233.08,0.00,233.08,0.00,1,10
  UNION ALL SELECT '2026-02','Gastos extras','Mercado Livre','1/2','',160.68,80.34,80.34,0.00,1,11
  UNION ALL SELECT '2026-02','Gastos extras','Celular novo','3','1/12',199.00,0.00,0.00,199.00,1,12
  UNION ALL SELECT '2026-03','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-03','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-03','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-03','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-03','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-03','Gastos extras','Uber','2','',182.49,0.00,182.49,0.00,1,6
  UNION ALL SELECT '2026-03','Gastos extras','Padaria','3','',245.11,0.00,0.00,245.11,1,7
  UNION ALL SELECT '2026-03','Gastos extras','Cinema','3','',41.78,0.00,0.00,41.78,1,8
  UNION ALL SELECT '2026-03','Gastos extras','Amazon','3','',65.22,0.00,0.00,65.22,1,9
  UNION ALL SELECT '2026-03','Gastos extras','Shopee','3','',82.53,0.00,0.00,82.53,1,10
  UNION ALL SELECT '2026-03','Gastos extras','Livraria','1','',114.17,114.17,0.00,0.00,1,11
  UNION ALL SELECT '2026-03','Gastos extras','Notebook','1','1/12',349.90,349.90,0.00,0.00,1,12
  UNION ALL SELECT '2026-03','Gastos extras','Celular novo','3','2/12',199.00,0.00,0.00,199.00,1,13
  UNION ALL SELECT '2026-04','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-04','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-04','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-04','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-04','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-04','Gastos extras','Restaurante','3','',98.95,0.00,0.00,98.95,1,6
  UNION ALL SELECT '2026-04','Gastos extras','Uber','3','',142.32,0.00,0.00,142.32,1,7
  UNION ALL SELECT '2026-04','Gastos extras','Amazon','3','',132.83,0.00,0.00,132.83,1,8
  UNION ALL SELECT '2026-04','Gastos extras','Padaria','1/2','',57.81,28.91,28.90,0.00,1,9
  UNION ALL SELECT '2026-04','Gastos extras','Livraria','3','',156.92,0.00,0.00,156.92,1,10
  UNION ALL SELECT '2026-04','Gastos extras','Notebook','1','2/12',349.90,349.90,0.00,0.00,1,11
  UNION ALL SELECT '2026-04','Gastos extras','Celular novo','3','3/12',199.00,0.00,0.00,199.00,1,12
  UNION ALL SELECT '2026-05','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-05','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-05','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-05','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-05','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-05','Saúde','Farmacia','2','',145.81,0.00,145.81,0.00,1,6
  UNION ALL SELECT '2026-05','Gastos extras','Shopee','2','',39.93,0.00,39.93,0.00,1,7
  UNION ALL SELECT '2026-05','Gastos extras','Pet shop','1','',165.03,165.03,0.00,0.00,1,8
  UNION ALL SELECT '2026-05','Gastos extras','Restaurante','1','',149.34,149.34,0.00,0.00,1,9
  UNION ALL SELECT '2026-05','Gastos extras','Notebook','1','3/12',349.90,349.90,0.00,0.00,1,10
  UNION ALL SELECT '2026-05','Gastos extras','Celular novo','3','4/12',199.00,0.00,0.00,199.00,1,11
  UNION ALL SELECT '2026-06','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-06','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-06','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-06','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-06','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-06','Saúde','Farmacia','3','',55.62,0.00,0.00,55.62,1,6
  UNION ALL SELECT '2026-06','Gastos extras','Shopee','2','',204.06,0.00,204.06,0.00,1,7
  UNION ALL SELECT '2026-06','Gastos extras','Padaria','2','',239.47,0.00,239.47,0.00,1,8
  UNION ALL SELECT '2026-06','Gastos extras','iFood','3','',95.13,0.00,0.00,95.13,1,9
  UNION ALL SELECT '2026-06','Gastos extras','Cinema','3','',144.30,0.00,0.00,144.30,1,10
  UNION ALL SELECT '2026-06','Gastos extras','Restaurante','2','',60.92,0.00,60.92,0.00,1,11
  UNION ALL SELECT '2026-06','Gastos extras','Pet shop','2','',151.75,0.00,151.75,0.00,1,12
  UNION ALL SELECT '2026-06','Gastos extras','Notebook','1','4/12',349.90,349.90,0.00,0.00,1,13
  UNION ALL SELECT '2026-06','Educação','Curso de ingles','2','1/6',210.00,0.00,210.00,0.00,1,14
  UNION ALL SELECT '2026-06','Gastos extras','Celular novo','3','5/12',199.00,0.00,0.00,199.00,1,15
  UNION ALL SELECT '2026-07','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-07','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-07','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-07','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-07','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-07','Gastos extras','Mercado Livre','1','',197.00,197.00,0.00,0.00,1,6
  UNION ALL SELECT '2026-07','Gastos extras','iFood','1','',254.83,254.83,0.00,0.00,1,7
  UNION ALL SELECT '2026-07','Gastos extras','Pet shop','2','',204.97,0.00,204.97,0.00,1,8
  UNION ALL SELECT '2026-07','Gastos extras','Uber','2','',180.04,0.00,180.04,0.00,1,9
  UNION ALL SELECT '2026-07','Gastos extras','Livraria','2','',63.80,0.00,63.80,0.00,1,10
  UNION ALL SELECT '2026-07','Gastos extras','Notebook','1','5/12',349.90,349.90,0.00,0.00,1,11
  UNION ALL SELECT '2026-07','Gastos extras','Geladeira','1/2','1/10',289.00,144.50,144.50,0.00,1,12
  UNION ALL SELECT '2026-07','Educação','Curso de ingles','2','2/6',210.00,0.00,210.00,0.00,1,13
  UNION ALL SELECT '2026-07','Gastos extras','Celular novo','3','6/12',199.00,0.00,0.00,199.00,1,14
  UNION ALL SELECT '2026-08','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-08','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-08','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-08','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-08','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-08','Saúde','Farmacia','1','',130.98,130.98,0.00,0.00,1,6
  UNION ALL SELECT '2026-08','Gastos extras','Livraria','1/2','',29.94,14.97,14.97,0.00,1,7
  UNION ALL SELECT '2026-08','Gastos extras','Padaria','2','',79.08,0.00,79.08,0.00,1,8
  UNION ALL SELECT '2026-08','Gastos extras','Amazon','2','',26.69,0.00,26.69,0.00,1,9
  UNION ALL SELECT '2026-08','Gastos extras','Pet shop','3','',173.31,0.00,0.00,173.31,1,10
  UNION ALL SELECT '2026-08','Gastos extras','Restaurante','2','',40.84,0.00,40.84,0.00,1,11
  UNION ALL SELECT '2026-08','Gastos extras','iFood','1','',227.01,227.01,0.00,0.00,1,12
  UNION ALL SELECT '2026-08','Gastos extras','Notebook','1','6/12',349.90,349.90,0.00,0.00,1,13
  UNION ALL SELECT '2026-08','Gastos extras','Geladeira','1/2','2/10',289.00,144.50,144.50,0.00,1,14
  UNION ALL SELECT '2026-08','Educação','Curso de ingles','2','3/6',210.00,0.00,210.00,0.00,1,15
  UNION ALL SELECT '2026-08','Gastos extras','Celular novo','3','7/12',199.00,0.00,0.00,199.00,1,16
  UNION ALL SELECT '2026-09','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-09','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-09','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-09','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-09','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-09','Saúde','Farmacia','3','',153.05,0.00,0.00,153.05,1,6
  UNION ALL SELECT '2026-09','Gastos extras','Amazon','1','',121.61,121.61,0.00,0.00,1,7
  UNION ALL SELECT '2026-09','Gastos extras','Pet shop','3','',37.73,0.00,0.00,37.73,1,8
  UNION ALL SELECT '2026-09','Gastos extras','Restaurante','3','',256.28,0.00,0.00,256.28,1,9
  UNION ALL SELECT '2026-09','Gastos extras','Shopee','1','',39.24,39.24,0.00,0.00,1,10
  UNION ALL SELECT '2026-09','Gastos extras','Notebook','1','7/12',349.90,349.90,0.00,0.00,1,11
  UNION ALL SELECT '2026-09','Gastos extras','Geladeira','1/2','3/10',289.00,144.50,144.50,0.00,1,12
  UNION ALL SELECT '2026-09','Educação','Curso de ingles','2','4/6',210.00,0.00,210.00,0.00,1,13
  UNION ALL SELECT '2026-09','Gastos extras','Celular novo','3','8/12',199.00,0.00,0.00,199.00,1,14
  UNION ALL SELECT '2026-10','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-10','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-10','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-10','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-10','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-10','Saúde','Farmacia','2','',79.00,0.00,79.00,0.00,1,6
  UNION ALL SELECT '2026-10','Gastos extras','Amazon','3','',259.83,0.00,0.00,259.83,1,7
  UNION ALL SELECT '2026-10','Gastos extras','Padaria','1','',252.71,252.71,0.00,0.00,1,8
  UNION ALL SELECT '2026-10','Gastos extras','Pet shop','2','',64.08,0.00,64.08,0.00,1,9
  UNION ALL SELECT '2026-10','Gastos extras','iFood','1','',138.12,138.12,0.00,0.00,1,10
  UNION ALL SELECT '2026-10','Gastos extras','Notebook','1','8/12',349.90,349.90,0.00,0.00,1,11
  UNION ALL SELECT '2026-10','Gastos extras','Geladeira','1/2','4/10',289.00,144.50,144.50,0.00,1,12
  UNION ALL SELECT '2026-10','Educação','Curso de ingles','2','5/6',210.00,0.00,210.00,0.00,1,13
  UNION ALL SELECT '2026-10','Gastos extras','Celular novo','3','9/12',199.00,0.00,0.00,199.00,1,14
  UNION ALL SELECT '2026-11','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-11','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,1,2
  UNION ALL SELECT '2026-11','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,1,3
  UNION ALL SELECT '2026-11','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-11','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,1,5
  UNION ALL SELECT '2026-11','Saúde','Farmacia','3','',79.93,0.00,0.00,79.93,1,6
  UNION ALL SELECT '2026-11','Gastos extras','Shopee','3','',152.42,0.00,0.00,152.42,1,7
  UNION ALL SELECT '2026-11','Gastos extras','Mercado Livre','3','',98.70,0.00,0.00,98.70,1,8
  UNION ALL SELECT '2026-11','Gastos extras','Uber','1','',162.28,162.28,0.00,0.00,1,9
  UNION ALL SELECT '2026-11','Gastos extras','Amazon','2','',241.06,0.00,241.06,0.00,1,10
  UNION ALL SELECT '2026-11','Gastos extras','iFood','2','',62.00,0.00,62.00,0.00,1,11
  UNION ALL SELECT '2026-11','Gastos extras','Padaria','2','',43.83,0.00,43.83,0.00,1,12
  UNION ALL SELECT '2026-11','Gastos extras','Notebook','1','9/12',349.90,349.90,0.00,0.00,1,13
  UNION ALL SELECT '2026-11','Gastos extras','Geladeira','1/2','5/10',289.00,144.50,144.50,0.00,1,14
  UNION ALL SELECT '2026-11','Educação','Curso de ingles','2','6/6',210.00,0.00,210.00,0.00,1,15
  UNION ALL SELECT '2026-11','Gastos extras','Celular novo','3','10/12',199.00,0.00,0.00,199.00,1,16
  UNION ALL SELECT '2026-12','Anuidade/Mensalidade','Netflix','1/2','',55.90,27.95,27.95,0.00,1,1
  UNION ALL SELECT '2026-12','Anuidade/Mensalidade','Spotify','1','',21.90,21.90,0.00,0.00,0,2
  UNION ALL SELECT '2026-12','Anuidade/Mensalidade','iCloud','2','',14.90,0.00,14.90,0.00,0,3
  UNION ALL SELECT '2026-12','Gastos fixos','Plano de celular','1','',59.99,59.99,0.00,0.00,1,4
  UNION ALL SELECT '2026-12','Gastos fixos','Seguro do carro','1','',189.00,189.00,0.00,0.00,0,5
  UNION ALL SELECT '2026-12','Saúde','Farmacia','1','',45.56,45.56,0.00,0.00,0,6
  UNION ALL SELECT '2026-12','Gastos extras','Restaurante','1/2','',73.00,36.50,36.50,0.00,1,7
  UNION ALL SELECT '2026-12','Gastos extras','Livraria','3','',98.83,0.00,0.00,98.83,1,8
  UNION ALL SELECT '2026-12','Gastos extras','Cinema','1/2','',118.01,59.01,59.00,0.00,0,9
  UNION ALL SELECT '2026-12','Gastos extras','Notebook','1','10/12',349.90,349.90,0.00,0.00,0,10
  UNION ALL SELECT '2026-12','Gastos extras','Geladeira','1/2','6/10',289.00,144.50,144.50,0.00,0,11
  UNION ALL SELECT '2026-12','Gastos extras','Celular novo','3','11/12',199.00,0.00,0.00,199.00,1,12
  ) x
 WHERE @popular = 1;

-- Linha do cartao em Contas: jan a nov pagos (dezembro pendente)
INSERT IGNORE INTO cartao_pago (usuario_id, mes, pago)
SELECT @t, x.mes, 1 FROM (
  SELECT '2026-01' AS mes
  UNION ALL SELECT '2026-02'
  UNION ALL SELECT '2026-03'
  UNION ALL SELECT '2026-04'
  UNION ALL SELECT '2026-05'
  UNION ALL SELECT '2026-06'
  UNION ALL SELECT '2026-07'
  UNION ALL SELECT '2026-08'
  UNION ALL SELECT '2026-09'
  UNION ALL SELECT '2026-10'
  UNION ALL SELECT '2026-11'
  ) x
 WHERE @popular = 1;

-- 05/12: descricao "Salario" do usuario demo ganha acento (igual a categoria)
UPDATE lancamentos SET descricao = _utf8mb4 X'53616CC3A172696F'
 WHERE usuario_id = @t AND descricao = 'Salario';
