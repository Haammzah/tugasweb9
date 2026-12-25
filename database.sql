CREATE DATABASE IF NOT EXISTS perpustakaan_crud
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpustakaan_crud;

CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    author VARCHAR(120) NOT NULL,
    publisher VARCHAR(120) NOT NULL,
    publish_year YEAR NOT NULL,
    category VARCHAR(80) NOT NULL,
    edition VARCHAR(80) DEFAULT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO books (title, author, publisher, publish_year, category, edition, stock) VALUES
('Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 'Novel', 'Edisi 1', 8),
('Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 1980, 'Sastra', 'Cetakan 2', 5),
('Pemrograman Web untuk Pemula', 'Budi Raharjo', 'Informatika', 2022, 'Teknologi', 'Edisi 1', 12);
