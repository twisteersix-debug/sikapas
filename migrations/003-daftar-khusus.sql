-- Migrasi 003: daftar khusus dari sheet Excel (purnabakti, tenaga medis, dll)
CREATE TABLE IF NOT EXISTS daftar_khusus (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kategori VARCHAR(40) NOT NULL,
  nip VARCHAR(20) NULL,
  nama VARCHAR(200) NOT NULL,
  jabatan VARCHAR(200) NULL,
  pangkat VARCHAR(100) NULL,
  pendidikan VARCHAR(60) NULL,
  jenis_kelamin VARCHAR(15) NULL,
  unit_kerja VARCHAR(200) NULL,
  keterangan VARCHAR(300) NULL,
  kolom1 VARCHAR(200) NULL,
  kolom2 VARCHAR(200) NULL,
  INDEX idx_daftar_kategori (kategori)
) ENGINE=InnoDB;
