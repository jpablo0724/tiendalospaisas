-- Nombres personalizados del banco de imágenes (ruta relativa a public_html/banco/).
CREATE TABLE IF NOT EXISTS banco_titulos (
  ruta VARCHAR(255) NOT NULL PRIMARY KEY,
  titulo VARCHAR(120) NOT NULL,
  actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
