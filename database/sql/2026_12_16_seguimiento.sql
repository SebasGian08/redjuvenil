-- ============================================================
-- Seguimiento de integrantes de células
-- Los tutores y timoneos registran cada contacto con sus integrantes.
-- ============================================================

USE RJSANFELIPE_BD;

-- Maestro: tipos de contacto (llamada, visita, WhatsApp, ...)
CREATE TABLE IF NOT EXISTS tipos_contacto (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre      VARCHAR(50)  NOT NULL,
    descripcion VARCHAR(200) NULL,
    estado      TINYINT      NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uk_tipos_contacto_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registro de cada seguimiento
CREATE TABLE IF NOT EXISTS seguimientos (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    celula_id               BIGINT UNSIGNED NOT NULL,
    persona_id              BIGINT UNSIGNED NOT NULL COMMENT 'Integrante al que se le hizo el seguimiento',
    tipo_contacto_id        BIGINT UNSIGNED NOT NULL,
    fecha_contacto          DATE            NOT NULL,
    detalle                 TEXT            NOT NULL,
    oracion                 TEXT            NULL     COMMENT 'Petición de oración',
    responsable_persona_id  BIGINT UNSIGNED NULL     COMMENT 'Tutor o timoneo que hizo el contacto',
    usuario_registro_id     BIGINT UNSIGNED NULL,
    created_at              TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP       NULL     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_seguimientos_celula_fecha (celula_id, fecha_contacto),
    KEY idx_seguimientos_persona_fecha (persona_id, fecha_contacto),
    CONSTRAINT fk_seguimientos_celula      FOREIGN KEY (celula_id)              REFERENCES celulas (id),
    CONSTRAINT fk_seguimientos_persona     FOREIGN KEY (persona_id)             REFERENCES personas (id),
    CONSTRAINT fk_seguimientos_tipo        FOREIGN KEY (tipo_contacto_id)       REFERENCES tipos_contacto (id),
    CONSTRAINT fk_seguimientos_responsable FOREIGN KEY (responsable_persona_id) REFERENCES personas (id),
    CONSTRAINT fk_seguimientos_usuario     FOREIGN KEY (usuario_registro_id)    REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tipos de contacto iniciales (se pueden editar en Configuración)
INSERT IGNORE INTO tipos_contacto (nombre, descripcion) VALUES
    ('LLAMADA',          'Llamada telefónica'),
    ('WHATSAPP',         'Mensaje o llamada por WhatsApp'),
    ('VISITA',           'Visita a su casa'),
    ('ENCUENTRO',        'Reunión o conversación en persona'),
    ('REUNIÓN DE CÉLULA','Conversación durante la reunión de célula');
