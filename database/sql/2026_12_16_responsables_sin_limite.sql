-- ============================================================
-- Cambio: cantidad variable de líderes y timoneos por célula
-- Antes: máximo 2 líderes y 2 timoneos (numero entre 1 y 2).
-- Ahora: sin límite; "numero" solo indica el orden.
-- ============================================================

USE RJSANFELIPE_BD;

ALTER TABLE celula_responsables
    DROP CONSTRAINT chk_celula_responsables_numero;

ALTER TABLE celula_responsables
    ADD CONSTRAINT chk_celula_responsables_numero CHECK (numero >= 1);
