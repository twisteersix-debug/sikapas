-- ============================================================
--  SIKAPAS.RIAU — Database Schema v2.0
--  Jalankan di phpMyAdmin atau: mysql -u root -p < database.sql
--
--  v2.0 (2026-11-30): diselaraskan dengan kode aplikasi v2.1.
--  v1.0 tidak punya tabel activity_log, dokumen_pegawai,
--  pengingat, kolom users.satker_id, kolom-kolom pegawai
--  (no_telepon, email, tanggal_lahir, alamat, no_ktp,
--  no_npwp, no_taspen, foto) dan kolom satker (kode,
--  alamat) — padahal semuanya dipakai kode. Instalasi baru
--  dari v1.0 pasti error 500 di banyak halaman.
--
--  Migrasi database lama: jalankan
--  migrations/001-v2-schema.sql (sekali saja).
--
--  TIDAK ADA user default di file ini. Akun admin dibuat
--  lewat CLI (bukan lewat file web tanpa login):
--      php bin/create-admin.php admin "PasswordKuat123"
--  Alasannya: repo ini publik — password default yang
--  tertulis di repo sama saja dengan tidak ada password.
-- ============================================================

CREATE DATABASE IF NOT EXISTS sipaten_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sipaten_db;

-- ── TABEL SATUAN KERJA ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS satker (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nama   VARCHAR(150) NOT NULL UNIQUE,
  kode   VARCHAR(30)  NULL,
  alamat VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ── TABEL PEGAWAI ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pegawai (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nip           VARCHAR(20)  NOT NULL UNIQUE,
  nama          VARCHAR(150) NOT NULL,
  jabatan       VARCHAR(150),
  golongan      VARCHAR(10),
  satker_id     INT,
  tmt_pns       DATE,
  status        ENUM('Aktif','Pensiun','Dalam Proses') DEFAULT 'Aktif',
  no_telepon    VARCHAR(20)  NULL,
  email         VARCHAR(150) NULL,
  tanggal_lahir DATE NULL,   -- dipakai pengingat pensiun (lahir + 58 th)
  alamat        VARCHAR(255) NULL,
  no_ktp        VARCHAR(20)  NULL,
  no_npwp       VARCHAR(25)  NULL,
  no_taspen     VARCHAR(25)  NULL,
  foto          VARCHAR(255) NULL,  -- path relatif, mis. uploads/foto/...
  jenis_kelamin VARCHAR(15)  NULL,
  pendidikan    VARCHAR(60)  NULL,
  pangkat       VARCHAR(80)  NULL,
  jenis_jabatan VARCHAR(40)  NULL,  -- ESELON III.a / FUNGSIONAL / PELAKSANA
  jabatan_konversi VARCHAR(120) NULL,
  nomor_sk      VARCHAR(150) NULL,
  tgl_sk        DATE NULL,
  kelas_jabatan INT NULL,
  tmt_cpns      DATE NULL,
  keterangan    VARCHAR(255) NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (satker_id) REFERENCES satker(id) ON DELETE SET NULL,
  INDEX idx_pegawai_satker (satker_id)
) ENGINE=InnoDB;

-- ── TABEL USERS (login) ────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nama       VARCHAR(100) NOT NULL,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,   -- bcrypt, via password_hash()
  role       ENUM('admin','operator','viewer','pegawai') DEFAULT 'operator',
  satker_id  INT NULL,  -- wajib diisi untuk operator/viewer/pegawai;
                         -- NULL = hanya boleh untuk admin. Kode API
                         -- memperlakukan non-admin tanpa satker
                         -- sebagai TIDAK PUNYA AKSES (bukan admin).
  pegawai_id INT NULL,  -- dipakai profile.php: akun -> data pegawai
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (satker_id) REFERENCES satker(id) ON DELETE SET NULL,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ── TABEL KENAIKAN GAJI BERKALA ────────────────────────────
CREATE TABLE IF NOT EXISTS kenaikan_gaji (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id  INT NOT NULL,
  gol_lama    VARCHAR(10) NOT NULL,
  gol_baru    VARCHAR(10) NOT NULL,
  tmt         DATE        NOT NULL,
  no_sk       VARCHAR(100),
  status      ENUM('Selesai','Proses','Belum') DEFAULT 'Belum',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
  INDEX idx_kgb_pegawai (pegawai_id)
) ENGINE=InnoDB;

-- ── TABEL TUNJANGAN ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tunjangan (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id       INT NOT NULL,
  jenis_tunjangan  VARCHAR(100) NOT NULL,
  nominal          DECIMAL(15,2) NOT NULL DEFAULT 0,
  periode          VARCHAR(20),     -- contoh: "Mei 2026"
  status           ENUM('Aktif','Verifikasi','Nonaktif') DEFAULT 'Aktif',
  created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
  INDEX idx_tunjangan_pegawai (pegawai_id)
) ENGINE=InnoDB;

-- ── TABEL SLKS / SKP ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS slks (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id  INT NOT NULL,
  periode     YEAR NOT NULL,
  nilai_skp   DECIMAL(5,2),
  perilaku    DECIMAL(5,2),
  total       DECIMAL(5,2),
  keterangan  VARCHAR(50),   -- Baik, Sangat Baik, Cukup, dst
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
  INDEX idx_slks_pegawai (pegawai_id)
) ENGINE=InnoDB;

-- ── TABEL DOKUMEN PEGAWAI (KTP/NPWP/TASPEN/dll) ────────────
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

-- ── TABEL PENGINGAT PENSIUN ────────────────────────────────
-- UNIQUE(pegawai_id) wajib ada: api/index.php memakai
-- INSERT ... ON DUPLICATE KEY UPDATE untuk modul pengingat.
CREATE TABLE IF NOT EXISTS pengingat (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id  INT NOT NULL UNIQUE,
  tgl_pensiun DATE NULL,
  catatan     VARCHAR(255) NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── TABEL ACTIVITY LOG ─────────────────────────────────────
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

-- ── TABEL ARSIP FILE ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS arsip (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  nama_file    VARCHAR(255) NOT NULL,
  path_file    VARCHAR(500) NOT NULL,
  tipe_file    VARCHAR(20),    -- PDF, Excel, Word, dst
  jenis_dokumen VARCHAR(50),   -- Kategori dokumen: SK CPNS, Ijazah, dst (dipakai filter + statistik arsip.php)
  keterangan   TEXT NULL,
  ukuran_kb    INT,
  uploaded_by  INT,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ═══════════════════════════════════════════════════════════
-- DATA AWAL (SEED) — tanpa user, tanpa NIP/nama asli
-- ═══════════════════════════════════════════════════════════

-- Satuan Kerja
INSERT INTO satker (nama) VALUES
('Kantor Wilayah'),
('Lapas Kelas IIA Pekanbaru'),
('Lapas Kelas IIA Bangkinang'),
('Rutan Kelas I Pekanbaru'),
('Bapas Kelas I Pekanbaru'),
('Lapas Perempuan Kelas IIA Pekanbaru');

-- Pegawai contoh (data dummy — ganti dengan data asli)
INSERT INTO pegawai (nip, nama, jabatan, golongan, satker_id, tmt_pns, status) VALUES
('198501012010011001', 'Pegawai Contoh Satu', 'Kepala Seksi',      'III/c', 1, '2010-01-01', 'Aktif'),
('197808152005012002', 'Pegawai Contoh Dua',   'Kepala Sub Bagian', 'III/d', 1, '2005-01-12', 'Aktif'),
('199002282015031003', 'Pegawai Contoh Tiga',  'Staf Pelaksana',    'II/c',  2, '2015-03-28', 'Aktif');

-- Kenaikan Gaji Berkala
INSERT INTO kenaikan_gaji (pegawai_id, gol_lama, gol_baru, tmt, no_sk, status) VALUES
(1, 'III/b', 'III/c', '2026-04-01', 'SK/001/IV/2026', 'Selesai'),
(3, 'II/b',  'II/c',  '2026-05-01', 'SK/002/V/2026', 'Proses');

-- Tunjangan
INSERT INTO tunjangan (pegawai_id, jenis_tunjangan, nominal, periode, status) VALUES
(1, 'Tunjangan Kinerja',  5500000, 'Mei 2026', 'Aktif'),
(2, 'Tunjangan Kinerja',  6200000, 'Mei 2026', 'Aktif'),
(3, 'Tunjangan Umum',     2700000, 'Mei 2026', 'Aktif');

-- SLKS
INSERT INTO slks (pegawai_id, periode, nilai_skp, perilaku, total, keterangan) VALUES
(1, 2025, 88, 89, 88.5, 'Baik'),
(2, 2025, 92, 91, 91.5, 'Sangat Baik'),
(3, 2025, 75, 77, 76.0, 'Cukup');

-- Arsip
INSERT INTO arsip (nama_file, path_file, tipe_file, ukuran_kb, uploaded_by) VALUES
('SK Kepala Kantor Wilayah 2026.pdf',        'uploads/dokumen/sk_kanwil_2026.pdf',     'PDF',   2458,  NULL),
('Daftar Nominatif Pegawai Mei 2026.xlsx',   'uploads/dokumen/nominatif_mei2026.xlsx', 'Excel', 1126,  NULL);
