-- Migración 004: comentarios entre docente y estudiante dentro de cada proyecto.
-- Ejecútala una vez en phpMyAdmin (pestaña SQL). No modifica datos existentes.

CREATE TABLE IF NOT EXISTS proyecto_comentarios (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  proyecto_id  INT UNSIGNED NOT NULL,
  parent_id    INT UNSIGNED NULL,          -- NULL = comentario inicial; si no, es una respuesta
  user_id      INT UNSIGNED NOT NULL,
  tema         VARCHAR(30)  NOT NULL DEFAULT 'general',
  referencia   VARCHAR(120) NULL,          -- p. ej. "Semana 3 · Clase 2"
  texto        TEXT NOT NULL,
  resuelto     TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_com_proy (proyecto_id, parent_id, created_at),
  FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES proyecto_comentarios(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Última vez que cada persona vio los comentarios de un proyecto (para los avisos de "nuevos")
CREATE TABLE IF NOT EXISTS proyecto_lecturas (
  proyecto_id  INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,
  visto_at     DATETIME NOT NULL,
  PRIMARY KEY (proyecto_id, user_id),
  FOREIGN KEY (proyecto_id) REFERENCES proyectos(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
