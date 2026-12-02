-- Editor con IA: cupo por usuario y registro de cada uso. Ejecutar una sola vez.
ALTER TABLE users ADD COLUMN ia_cupo SMALLINT UNSIGNED NULL AFTER acceso_hasta; -- NULL = cupo por defecto

CREATE TABLE IF NOT EXISTS ia_usos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  estado VARCHAR(12) NOT NULL DEFAULT 'procesando', -- procesando | ok | error (solo 'ok' consume crédito)
  prompt VARCHAR(500) NOT NULL,
  origen VARCHAR(255) NULL,
  resultado VARCHAR(80) NULL,
  error VARCHAR(255) NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, creado_en),
  INDEX (creado_en),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
