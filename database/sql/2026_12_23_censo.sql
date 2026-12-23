-- Censo (equivale a las migraciones 2026_12_23_000001 y 2026_12_23_000002).
-- Úsalo si tu base NO tiene la tabla "migrations" (se creó con SQL, no con "php artisan migrate").
-- Selecciona primero la base de datos del sistema en phpMyAdmin.

ALTER TABLE personas
    ADD COLUMN distrito           VARCHAR(80)  NULL AFTER direccion,
    ADD COLUMN grado_instruccion  VARCHAR(30)  NULL AFTER distrito,
    ADD COLUMN profesion          VARCHAR(100) NULL AFTER grado_instruccion,
    ADD COLUMN emergencia_nombre  VARCHAR(150) NULL COMMENT 'En caso de emergencia llamar a' AFTER profesion,
    ADD COLUMN emergencia_celular VARCHAR(30)  NULL AFTER emergencia_nombre;

CREATE TABLE censo_registros (
    id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombres             VARCHAR(100) NOT NULL,
    apellido_paterno    VARCHAR(80)  NOT NULL,
    apellido_materno    VARCHAR(80)  NULL,
    celular             VARCHAR(30)  NOT NULL,
    fecha_nacimiento    DATE         NOT NULL,
    sexo                ENUM('M','F') NOT NULL,
    direccion           VARCHAR(250) NOT NULL,
    distrito            VARCHAR(80)  NOT NULL,
    ministerio_id       BIGINT UNSIGNED NULL COMMENT 'Red a la que dice pertenecer; vacío = ninguna o no sabe',
    bautizado           TINYINT      NOT NULL DEFAULT 0,
    fecha_bautismo      DATE         NULL,
    grado_instruccion   VARCHAR(30)  NOT NULL,
    profesion           VARCHAR(100) NULL,
    emergencia_nombre   VARCHAR(150) NOT NULL,
    emergencia_celular  VARCHAR(30)  NOT NULL,
    estado              ENUM('PENDIENTE','APROBADO','RECHAZADO') NOT NULL DEFAULT 'PENDIENTE',
    motivo_rechazo      VARCHAR(250) NULL,
    persona_id          BIGINT UNSIGNED NULL COMMENT 'Persona creada o actualizada al aprobar',
    usuario_revision_id BIGINT UNSIGNED NULL,
    fecha_revision      DATETIME     NULL,
    created_at          TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_censo_estado_fecha (estado, created_at),
    CONSTRAINT fk_censo_ministerio FOREIGN KEY (ministerio_id)    REFERENCES ministerios (id),
    CONSTRAINT fk_censo_persona FOREIGN KEY (persona_id)          REFERENCES personas (id),
    CONSTRAINT fk_censo_usuario FOREIGN KEY (usuario_revision_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
