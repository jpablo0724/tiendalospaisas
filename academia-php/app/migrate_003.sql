-- Perfiles y pagos. Ejecutar una sola vez.
-- Roles: 'superadmin' (edita todo, aprueba pagos) y 'estudiante' (solo descarga, si tiene acceso vigente).
ALTER TABLE users ADD COLUMN acceso_hasta DATE NULL AFTER rol;

CREATE TABLE IF NOT EXISTS pagos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  archivo VARCHAR(80) NOT NULL,
  estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
  nota VARCHAR(255) NULL,
  dias SMALLINT UNSIGNED NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revisado_en DATETIME NULL,
  revisado_por INT UNSIGNED NULL,
  INDEX (user_id, id),
  INDEX (estado),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
