-- =====================================================================
-- 002_cartas_iniciais.sql (versao Azure SQL / T-SQL) = mesma coisa que sql/002_cartas_iniciais.sql
-- Mudancas: textos com acento ganham N'...' (Unicode); sem SET NAMES.
-- =====================================================================
INSERT INTO jogos (nome, franquia, plataforma, genero, nota, vezes_zerado, ultimo_ano_jogado, status, comentario) VALUES
('Final Fantasy VI', 'Final Fantasy', 'SNES', 'JRPG', 11.0, 4, 2026, 'zerado', 'Fora da escala. Rejoguei este ano pela quarta vez.'),
('Lufia II', 'Lufia', 'SNES', 'JRPG', 9.7, 3, NULL, 'zerado', N'Muito acima do primeiro. Zerado três vezes.'),
('Suikoden II', 'Suikoden', 'PS1', 'JRPG', NULL, 0, NULL, 'dropado', N'Dropei pelo inventário minúsculo. Só volto com mod que expanda.');
