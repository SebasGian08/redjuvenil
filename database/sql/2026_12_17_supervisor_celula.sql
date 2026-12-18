-- Cargo SUPERVISOR por célula (equivale a la migración 2026_12_17_000001)
USE RJSANFELIPE_BD;
ALTER TABLE celula_responsables
    MODIFY cargo ENUM('SUPERVISOR', 'LIDER', 'TIMONEO') NOT NULL;
ALTER TABLE celula_responsables_historial
    MODIFY cargo ENUM('SUPERVISOR', 'LIDER', 'TIMONEO') NOT NULL;
