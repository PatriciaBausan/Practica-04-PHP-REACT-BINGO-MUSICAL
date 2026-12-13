CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL,
    alias VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partidas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,

    modo ENUM('simple', 'mix') NOT NULL,

    emociones JSON NOT NULL,
    temas JSON NOT NULL,

    ronda INT UNSIGNED NOT NULL DEFAULT 0,
    total_sorteo TINYINT UNSIGNED NOT NULL,

    version INT UNSIGNED NOT NULL DEFAULT 1,

    estado ENUM(
        'en_curso',
        'linea',
        'bingo'
    ) NOT NULL DEFAULT 'en_curso',

    request_id CHAR(36) DEFAULT NULL,

    creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_partidas_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_partidas_request
        UNIQUE (usuario_id, request_id),

    CONSTRAINT chk_partidas_total_sorteo
        CHECK (total_sorteo BETWEEN 9 AND 15),

    INDEX idx_partidas_usuario_fecha (usuario_id, creada_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS partida_canciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    partida_id INT UNSIGNED NOT NULL,

    origen_id INT UNSIGNED NOT NULL,

    titulo VARCHAR(255) NOT NULL,
    artista VARCHAR(255) NOT NULL,
    audio_path VARCHAR(500) NOT NULL,

    tema_slug VARCHAR(50) NOT NULL,
    emocion_slug VARCHAR(50) NOT NULL,

    posicion_sorteo TINYINT UNSIGNED NOT NULL,
    posicion_carton TINYINT UNSIGNED DEFAULT NULL,

    marcada BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT fk_partida_canciones_partida
        FOREIGN KEY (partida_id)
        REFERENCES partidas(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_partida_cancion_origen
        UNIQUE (partida_id, origen_id),

    CONSTRAINT uq_partida_posicion_sorteo
        UNIQUE (partida_id, posicion_sorteo),

    CONSTRAINT uq_partida_posicion_carton
        UNIQUE (partida_id, posicion_carton),

    CONSTRAINT chk_posicion_sorteo
        CHECK (posicion_sorteo BETWEEN 1 AND 15),

    CONSTRAINT chk_posicion_carton
        CHECK (
            posicion_carton IS NULL
            OR posicion_carton BETWEEN 0 AND 8
        ),

    INDEX idx_partida_canciones_partida (partida_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;