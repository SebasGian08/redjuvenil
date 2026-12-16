-- Persona bautizada aunque no recuerde la fecha (equivale a la migración 2026_12_16_000001)
USE RJSANFELIPE_BD;
ALTER TABLE personas
    ADD COLUMN bautizado TINYINT NOT NULL DEFAULT 0 COMMENT '1 = bautizado (la fecha de bautismo es opcional)' AFTER fecha_conversion;
UPDATE personas SET bautizado = 1 WHERE fecha_bautismo IS NOT NULL;
