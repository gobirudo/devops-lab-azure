-- =====================================================================
-- 007 (versao Azure SQL / T-SQL): "Jogando agora" com 1 offline + 1 online
-- Coluna nova "online": 1 = jogo online (ex.: PUBG), 0 = offline (padrao).
-- O que mudou do MariaDB (sql/007):
--   TINYINT(1)               -> TINYINT (sem o "(1)")
--   ADD COLUMN IF NOT EXISTS -> IF COL_LENGTH(...) IS NULL
--   Comandos que usam a coluna nova vao dentro de EXEC(...) (mesmo motivo do 006)
-- Pode rodar de novo sem estragar nada.
-- =====================================================================

-- 1) Coluna nova
IF COL_LENGTH(N'dbo.jogos', N'online') IS NULL
    ALTER TABLE dbo.jogos ADD online TINYINT NOT NULL CONSTRAINT df_jogos_online DEFAULT 0;

-- 2) PUBG como jogo online em andamento (cria a carta se ainda nao existir)
EXEC(N'
INSERT INTO dbo.jogos (nome, franquia, plataforma, genero, status, online)
SELECT N''PUBG: Battlegrounds'', N''PUBG'', N''PC'', N''Ação'', N''jogando'', 1
WHERE NOT EXISTS (SELECT 1 FROM dbo.jogos WHERE nome LIKE N''PUBG%'');

UPDATE dbo.jogos SET status = N''jogando'', online = 1 WHERE nome LIKE N''PUBG%'';

-- 3) Conferencia: deve listar o FF (online=0) e o PUBG (online=1)
SELECT id, nome, status, online, progresso FROM dbo.jogos WHERE status = N''jogando'';
');
