-- Migración 005: enlace de la demo publicada en GitHub Pages (campo opcional del proyecto).
-- Ejecútala una vez en phpMyAdmin (pestaña SQL). No modifica datos existentes.

ALTER TABLE proyectos
  ADD COLUMN demo_url VARCHAR(255) NULL AFTER repo_url;
