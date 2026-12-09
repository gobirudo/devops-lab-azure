CREATE TABLE IF NOT EXISTS jogos (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome              VARCHAR(120) NOT NULL,
    franquia          VARCHAR(80)  NULL,
    plataforma        VARCHAR(40)  NOT NULL,
    genero            VARCHAR(40)  NOT NULL,
    nota              DECIMAL(3,1) NULL,
    vezes_zerado      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ultimo_ano_jogado SMALLINT UNSIGNED NULL,
    status            ENUM('zerado','jogando','dropado','na_fila') NOT NULL DEFAULT 'zerado',
    comentario        TEXT NULL,
    imagem            VARCHAR(255) NULL,
    criado_em         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_nota CHECK (nota IS NULL OR nota BETWEEN 0 AND 11),
    INDEX idx_nota (nota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
