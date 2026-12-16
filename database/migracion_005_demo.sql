-- Migración 005: enlace de la demo publicada en cada proyecto.
-- Ejecutar una sola vez en phpMyAdmin (pestaña SQL) sobre la base de la plataforma.
ALTER TABLE proyectos ADD COLUMN demo_url VARCHAR(255) NULL AFTER repo_url;
