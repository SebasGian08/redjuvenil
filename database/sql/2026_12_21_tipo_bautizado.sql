-- Tipo de persona BAUTIZADO (equivale a la migración 2026_12_21_000001).
-- Selecciona primero la base de datos del sistema en phpMyAdmin.
INSERT IGNORE INTO personas_tipo (nombre, descripcion, estado)
VALUES ('BAUTIZADO', 'Persona bautizada (se asigna automáticamente)', 1);

-- Bautizados que eran asistente, miembro o visitante. Tutores, timoteos, servidores, etc. conservan su tipo.
UPDATE personas
SET tipo_persona_id = (SELECT id FROM personas_tipo WHERE nombre = 'BAUTIZADO')
WHERE bautizado = 1
  AND tipo_persona_id IN (SELECT id FROM personas_tipo WHERE nombre IN ('ASISTENTE', 'MIEMBRO', 'VISITANTE'));
