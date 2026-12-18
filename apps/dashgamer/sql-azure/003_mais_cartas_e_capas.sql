-- =====================================================================
-- 003_mais_cartas_e_capas.sql (versao Azure SQL / T-SQL) = mesma coisa que sql/003_mais_cartas_e_capas.sql
-- Mudancas: textos com acento ganham N'...' (Unicode); sem SET NAMES.
-- =====================================================================
INSERT INTO jogos (nome, franquia, plataforma, genero, nota, vezes_zerado, ultimo_ano_jogado, status, comentario, imagem) VALUES
('Chrono Trigger', 'Chrono', 'SNES', 'JRPG', 9.8, 3, 2025, 'zerado', N'Clássico absoluto. Rejogado recentemente.', 'chrono-trigger.jpg'),
('Diablo II', 'Diablo', 'PC', 'Action RPG', 9.9, 1, NULL, 'zerado', 'Lenda do PC.', 'diablo2.jpg'),
('Yu-Gi-Oh! Forbidden Memories', 'Yu-Gi-Oh!', 'PS1', 'Card Game', 9.9, 5, NULL, 'zerado', 'Zerado cinco vezes. Viciante.', 'ygo-fm.jpg'),
('Final Fantasy Tactics', 'Final Fantasy', 'PS1', N'Tático', 9.7, 2, 2026, 'zerado', N'Rejogado mês passado.', 'fft.jpg'),
('Zelda: A Link to the Past', 'Zelda', 'SNES', N'Ação-aventura', 9.7, 3, NULL, 'zerado', N'Todos os Zeldas que joguei estão nesse patamar.', 'zelda-alttp.jpg'),
('Ni no Kuni', 'Ni no Kuni', 'PS3', 'JRPG', 9.4, 2, NULL, 'zerado', 'A Ira da Bruxa Branca. Zerado duas vezes.', 'ninokuni.jpg'),
('Secret of Mana', 'Mana', 'SNES', 'Action RPG', 7.0, 1, 2026, 'zerado', N'Zerado este ano. Não envelheceu tão bem.', 'secret-of-mana.jpg');

UPDATE jogos SET imagem = 'ff6.jpg'       WHERE nome = 'Final Fantasy VI';
UPDATE jogos SET imagem = 'lufia2.jpg'    WHERE nome = 'Lufia II';
UPDATE jogos SET imagem = 'suikoden2.jpg' WHERE nome = 'Suikoden II';
