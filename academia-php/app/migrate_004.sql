-- Recuperación de contraseña (token aparte del de verificación de correo). Ejecutar una sola vez.
ALTER TABLE users
  ADD COLUMN reset_hash CHAR(64) NULL,
  ADD COLUMN reset_expira DATETIME NULL,
  ADD INDEX (reset_hash);
