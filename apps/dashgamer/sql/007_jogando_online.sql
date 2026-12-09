-- 007: "Jogando agora" com 2 jogos (1 offline + 1 online)
-- Coluna nova "online": 1 = jogo online (ex.: PUBG), 0 = offline (padrao).
-- Rodar UMA vez no PRD-DB (pode rodar de novo sem estragar nada).
SET NAMES utf8mb4;

-- 1) Coluna nova (IF NOT EXISTS = seguro rodar 2x)
ALTER TABLE jogos
    ADD COLUMN IF NOT EXISTS online TINYINT(1) NOT NULL DEFAULT 0 AFTER progresso;

-- 2) PUBG como jogo online em andamento (cria a carta se ainda nao existir)
INSERT INTO jogos (nome, franquia, plataforma, genero, status, online)
SELECT 'PUBG: Battlegrounds', 'PUBG', 'PC', 'Ação', 'jogando', 1
WHERE NOT EXISTS (SELECT 1 FROM jogos WHERE nome LIKE 'PUBG%');

UPDATE jogos SET status = 'jogando', online = 1 WHERE nome LIKE 'PUBG%';

-- 3) Conferencia: deve listar o FF (online=0) e o PUBG (online=1)
SELECT id, nome, status, online, progresso FROM jogos WHERE status = 'jogando';
