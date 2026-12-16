CREATE DATABASE IF NOT EXISTS bucket_storage CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bucket_storage;

CREATE TABLE IF NOT EXISTS buckets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS folders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bucket_id INT NOT NULL,
  parent_id INT NULL,
  name VARCHAR(60) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_folder_bucket FOREIGN KEY (bucket_id) REFERENCES buckets(id) ON DELETE CASCADE,
  CONSTRAINT fk_folder_parent FOREIGN KEY (parent_id) REFERENCES folders(id) ON DELETE CASCADE,
  UNIQUE KEY unique_folder (bucket_id, parent_id, name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  bucket_id INT NOT NULL,
  folder_id INT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120),
  file_size BIGINT NOT NULL DEFAULT 0,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_file_bucket FOREIGN KEY (bucket_id) REFERENCES buckets(id) ON DELETE CASCADE,
  CONSTRAINT fk_file_folder FOREIGN KEY (folder_id) REFERENCES folders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO buckets (name) VALUES
('bucket-akademik'),
('bucket-dosen'),
('bucket-materi'),
('bucket-administrasi'),
('bucket-arsip');

-- Struktur folder awal sesuai kebutuhan tugas
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Data_Mahasiswa' FROM buckets WHERE name='bucket-akademik';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Data_Nilai' FROM buckets WHERE name='bucket-akademik';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Kartu_Rencana_Studi' FROM buckets WHERE name='bucket-akademik';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Transkrip_Nilai' FROM buckets WHERE name='bucket-akademik';

INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Data_Dosen' FROM buckets WHERE name='bucket-dosen';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'RPS' FROM buckets WHERE name='bucket-dosen';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Materi_Pengajaran' FROM buckets WHERE name='bucket-dosen';

INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Materi_Kuliah' FROM buckets WHERE name='bucket-materi';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Modul' FROM buckets WHERE name='bucket-materi';

INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Surat_Menyurat' FROM buckets WHERE name='bucket-administrasi';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Dokumen_Keuangan' FROM buckets WHERE name='bucket-administrasi';

INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Arsip_Akademik' FROM buckets WHERE name='bucket-arsip';
INSERT IGNORE INTO folders (bucket_id, parent_id, name)
SELECT id, NULL, 'Arsip_Lama' FROM buckets WHERE name='bucket-arsip';
