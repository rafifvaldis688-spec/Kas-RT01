CREATE DATABASE IF NOT EXISTS laporan_kas_rt
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE laporan_kas_rt;

CREATE TABLE IF NOT EXISTS transaksi (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  tanggal DATE NOT NULL,
  jenis ENUM('income', 'expense') NOT NULL,
  jumlah BIGINT UNSIGNED NOT NULL,
  keterangan VARCHAR(180) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_transaksi_tanggal (tanggal, id),
  CONSTRAINT chk_transaksi_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB;
