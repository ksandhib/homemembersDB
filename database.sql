-- ============================================================
-- SSS Family Backup / PHP + MySQL Database Schema
-- Hostinger-compatible MySQL schema for the PHP version
-- Create the database in Hostinger first, select it in phpMyAdmin,
-- then import this file.
-- ============================================================

-- ------------------------------------------------------------
-- Admin users
-- Passwords are verified in PHP with password_verify().
-- Default login:
--   Username: sss
--   Password: sss2006
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Categories map to folders inside public_html/uploads/
-- Folder names are sanitized in PHP.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Uploaded files
-- filename stores a browser-usable relative path:
--   uploads/{category_folder}/{stored_filename}
-- file_type stores MIME type when provided, otherwise extension/fallback.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS artworks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  filename VARCHAR(500) NOT NULL,
  file_type VARCHAR(120) NOT NULL DEFAULT 'application/octet-stream',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_category (category_id),
  KEY idx_date (created_at),
  CONSTRAINT fk_artworks_category
    FOREIGN KEY (category_id)
    REFERENCES categories(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password)
VALUES ('sss', '$2y$10$435J92sy8BESy9QOgq4QquKBOa0mj3sE.zw9NLeD8QbGh0AEmtPMi')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO categories (name) VALUES
  ('Sandhib'),
  ('Saranya'),
  ('Kumar'),
  ('Amma Artworks'),
  ('Family Videos')
ON DUPLICATE KEY UPDATE name = VALUES(name);
