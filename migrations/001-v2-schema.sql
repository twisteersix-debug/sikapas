-- ============================================================
--  Migrasi v1.0 -> v2.0 — jalankan SEKALI di database lama
--  (yang dibuat dari database.sql v1.0)
--  mysql -u root -p sipaten_db < migrations/001-v2-schema.sql
--
--  Catatan: MySQL tidak mendukung ADD COLUMN IF NOT EXISTS,
--  jadi statement yang kolomnya sudah ada akan error
--  "Duplicate column name" — itu aman diabaikan, lanjutkan
--  ke statement berikutnya.
-- ============================================================

USE sipaten_db;

-- users: satker_id + role 'pegawai'
ALTER TABLE users ADD COLUMN satker_id INT NULL AFTER role;
ALTER TABLE users ADD CONSTRAINT fk_users_satker
  FOREIGN KEY (satker_id) REFERENCES satker(id) ON DELETE SET NULL;
ALTER TABLE users MODIFY COLUMN role
  ENUM('admin','operator','viewer','pegawai') DEFAULT 'operator';

-- users: pegawai_id (dipakai profile.php)
ALTER TABLE users ADD COLUMN pegawai_id INT NULL AFTER satker_id;
ALTER TABLE users ADD CONSTRAINT fk_users_pegawai
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL;

-- satker: kode + alamat
ALTER TABLE satker ADD COLUMN kode VARCHAR(30) NULL AFTER nama;
ALTER TABLE satker ADD COLUMN alamat VARCHAR(255) NULL AFTER kode;

-- pegawai: kolom-kolom yang dipakai api/index.php
ALTER TABLE pegawai ADD COLUMN no_telepon VARCHAR(20) NULL AFTER status;
ALTER TABLE pegawai ADD COLUMN email VARCHAR(150) NULL AFTER no_telepon;
ALTER TABLE pegawai ADD COLUMN tanggal_lahir DATE NULL AFTER email;
ALTER TABLE pegawai ADD COLUMN alamat VARCHAR(255) NULL AFTER tanggal_lahir;
ALTER TABLE pegawai ADD COLUMN no_ktp VARCHAR(20) NULL AFTER alamat;
ALTER TABLE pegawai ADD COLUMN no_npwp VARCHAR(25) NULL AFTER no_ktp;
ALTER TABLE pegawai ADD COLUMN no_taspen VARCHAR(25) NULL AFTER no_npwp;
ALTER TABLE pegawai ADD COLUMN foto VARCHAR(255) NULL AFTER no_taspen;

-- Tabel baru (wajib — dipakai kode v2.1)
CREATE TABLE IF NOT EXISTS dokumen_pegawai (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id    INT NOT NULL,
  jenis_dokumen VARCHAR(100) NOT NULL,
  nama_file     VARCHAR(255) NOT NULL,
  path_file     VARCHAR(500) NOT NULL,
  keterangan    TEXT NULL,
  tgl_berlaku   DATE NULL,
  uploaded_by   INT NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id)  REFERENCES pegawai(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_dokumen_pegawai (pegawai_id)
) ENGINE=InnoDB;

-- UNIQUE(pegawai_id) wajib: API memakai ON DUPLICATE KEY UPDATE
CREATE TABLE IF NOT EXISTS pengingat (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id  INT NOT NULL UNIQUE,
  tgl_pensiun DATE NULL,
  catatan     VARCHAR(255) NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_log (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NULL,
  user_nama  VARCHAR(100) NULL,
  aksi       VARCHAR(50)  NULL,
  modul      VARCHAR(50)  NULL,
  detail     TEXT NULL,
  ip_address VARCHAR(45)  NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_log_created (created_at),
  INDEX idx_log_modul (modul)
) ENGINE=InnoDB;

-- PENTING: ganti password default setelah migrasi.
-- Akun admin lama (admin / Admin123!) hash-nya tertulis di
-- repo publik v1.0 — anggap sudah bocor. Reset lewat CLI:
--   php bin/create-admin.php admin "PasswordBaruYangKuat"
-- (skrip itu update user yang sudah ada, bukan cuma insert)

-- 2026-12-01: kolom kategori + keterangan tabel arsip.
-- arsip.php (kartu Statistik + filter kategori) dan API arsip memakainya,
-- tapi kolomnya tidak ada di skema v2.0 — tanpa ini arsip.php fatal 500
-- untuk pengguna yang bisa edit. Jalankan di DB yang sudah ada:
ALTER TABLE arsip
  ADD COLUMN IF NOT EXISTS jenis_dokumen VARCHAR(50) NULL AFTER tipe_file,
  ADD COLUMN IF NOT EXISTS keterangan TEXT NULL AFTER jenis_dokumen;
