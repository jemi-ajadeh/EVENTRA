CREATE DATABASE IF NOT EXISTS eventra_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eventra_db;
CREATE TABLE IF NOT EXISTS users(
 id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(120) NOT NULL,nim VARCHAR(40) UNIQUE NULL,
 email VARCHAR(150) NOT NULL UNIQUE,password VARCHAR(255) NOT NULL,
 role ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS kategori(
 id INT AUTO_INCREMENT PRIMARY KEY,nama VARCHAR(100) NOT NULL UNIQUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS kegiatan(
 id INT AUTO_INCREMENT PRIMARY KEY,judul VARCHAR(180) NOT NULL,kategori_id INT NOT NULL,
 deskripsi TEXT NOT NULL,tanggal DATE NOT NULL,waktu TIME NOT NULL,lokasi VARCHAR(180) NOT NULL,
 kuota INT NOT NULL,poster VARCHAR(255) NULL,status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
 admin_id INT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_kegiatan_kategori FOREIGN KEY(kategori_id) REFERENCES kategori(id) ON DELETE RESTRICT,
 CONSTRAINT fk_kegiatan_admin FOREIGN KEY(admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS pendaftaran(
 id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,kegiatan_id INT NOT NULL,
 status ENUM('Menunggu','Diterima','Ditolak') NOT NULL DEFAULT 'Menunggu',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY unique_pendaftaran(user_id,kegiatan_id),
 CONSTRAINT fk_pendaftaran_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_pendaftaran_kegiatan FOREIGN KEY(kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB;
INSERT IGNORE INTO kategori(nama) VALUES('Seminar'),('Workshop'),('Webinar'),('Kompetisi'),('Organisasi'),('Pelatihan');
-- Akun admin demo: admin@eventra.local / password
INSERT IGNORE INTO users(nama,nim,email,password,role) VALUES
('Administrator EVENTRA',NULL,'admin@eventra.local','$2y$12$EcVjxvkLXG2sr3LQcFGeu.rGtr2y2qRbCgkubCtTIQBVyeLbevgb.','admin');
