-- Solo si ya tienes la base creada con la versión anterior de quiropracticly.sql.
-- Ejecuta UNA vez (si una columna ya existe, MySQL avisará y puedes ignorarlo).
ALTER TABLE pacientes ADD COLUMN diagnostico TEXT NULL AFTER notas;
ALTER TABLE pacientes ADD COLUMN fecha_inicio DATE NULL AFTER diagnostico;
