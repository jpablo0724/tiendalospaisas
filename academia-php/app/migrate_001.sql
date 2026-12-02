-- Migración para la base ya creada (tabla users existente). Ejecutar una sola vez.
ALTER TABLE users
  ADD COLUMN verificado TINYINT(1) NOT NULL DEFAULT 1 AFTER rol,
  ADD COLUMN token_hash CHAR(64) NULL AFTER verificado,
  ADD COLUMN token_expira DATETIME NULL AFTER token_hash,
  ADD INDEX (token_hash);

CREATE TABLE IF NOT EXISTS registro_intentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  tipo VARCHAR(10) NOT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ip, tipo, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
