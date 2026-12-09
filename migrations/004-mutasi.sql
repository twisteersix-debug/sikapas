-- Migrasi 004: riwayat mutasi pegawai antar satker
CREATE TABLE IF NOT EXISTS mutasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pegawai_id INT NOT NULL,
  satker_asal_id INT NULL,
  satker_tujuan_id INT NOT NULL,
  tgl_mutasi DATE NOT NULL,
  nomor_sk VARCHAR(150) NULL,
  keterangan VARCHAR(300) NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pegawai_id) REFERENCES pegawai(id) ON DELETE CASCADE,
  FOREIGN KEY (satker_asal_id) REFERENCES satker(id) ON DELETE SET NULL,
  FOREIGN KEY (satker_tujuan_id) REFERENCES satker(id) ON DELETE CASCADE,
  INDEX idx_mutasi_pegawai (pegawai_id)
) ENGINE=InnoDB;
