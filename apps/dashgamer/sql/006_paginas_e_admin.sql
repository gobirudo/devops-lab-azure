-- 006: wishlist, hype, progresso, vídeo, bio, músicas e login do admin
-- Pode rodar mais de uma vez sem quebrar (IF NOT EXISTS / INSERT IGNORE).
SET NAMES utf8mb4;

-- 1) "na_fila" vira "wishlist": primeiro aceita os dois, converte, depois remove o antigo
ALTER TABLE jogos MODIFY status ENUM('zerado','jogando','dropado','na_fila','wishlist') NOT NULL DEFAULT 'zerado';
UPDATE jogos SET status = 'wishlist' WHERE status = 'na_fila';
ALTER TABLE jogos MODIFY status ENUM('zerado','jogando','dropado','wishlist') NOT NULL DEFAULT 'zerado';

-- 2) Campos novos
ALTER TABLE jogos
    ADD COLUMN IF NOT EXISTS hype       TINYINT UNSIGNED NULL AFTER status,
    ADD COLUMN IF NOT EXISTS progresso  TINYINT UNSIGNED NULL AFTER hype,
    ADD COLUMN IF NOT EXISTS link_video VARCHAR(255)     NULL AFTER imagem;

UPDATE jogos SET hype = 5 WHERE nome = 'God of War Ragnarök';
UPDATE jogos SET hype = 4 WHERE nome = 'Golden Sun';
UPDATE jogos SET hype = 3 WHERE nome = 'Lufia: The Ruins of Lore';
UPDATE jogos SET progresso = 60 WHERE nome = 'The Legend of Zelda: Twilight Princess';

-- 3) Bio (uma linha só, id = 1)
CREATE TABLE IF NOT EXISTS perfil (
    id        TINYINT UNSIGNED PRIMARY KEY,
    nome      VARCHAR(80)  NOT NULL,
    cargo     VARCHAR(120) NOT NULL,
    bio       TEXT         NULL,
    tags      VARCHAR(255) NULL,
    linkedin  VARCHAR(255) NULL,
    github    VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO perfil (id, nome, cargo, bio, tags) VALUES (
    1, 'Juan', 'Infra · DevOps · Colecionador',
    'Cresci no SNES e no PS1. Hoje automatizo servidores de dia e zero JRPG de noite. Este site é meu lab: Git, Jenkins, Ansible e AWS servindo minhas cartas.',
    'AZ-104,AZ-500,Linux,Ansible,Docker,JRPG'
);

-- 4) Playlist do player (vídeos do YouTube)
CREATE TABLE IF NOT EXISTS musicas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titulo      VARCHAR(120) NOT NULL,
    jogo        VARCHAR(120) NULL,
    youtube_id  CHAR(11)     NOT NULL,
    ordem       SMALLINT     NOT NULL DEFAULT 0,
    criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Login do admin: senha só como hash; tentativas para frear força bruta
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario       VARCHAR(40)  NOT NULL UNIQUE,
    senha_hash    VARCHAR(255) NOT NULL,
    ultimo_login  TIMESTAMP    NULL,
    criado_em     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_tentativas (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL,
    criado_em  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_data (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SELECT status, COUNT(*) AS qtd FROM jogos GROUP BY status;
