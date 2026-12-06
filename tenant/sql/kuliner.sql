-- Migrasi untuk fitur pre-order kuliner (keranjang BNEAT )
-- Jalankan sekali pada database yang sudah ter-import:
--   mysql -u root beat_and_eat < sql/kuliner.sql
USE beat_and_eat;

CREATE TABLE IF NOT EXISTS pemesanan_kuliner (
  id_pemesanan_kuliner INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan         VARCHAR(20) NOT NULL UNIQUE,
  tanggal_pemesanan    DATETIME NOT NULL,
  nama_pemesan         VARCHAR(100) NOT NULL,
  email_pemesan        VARCHAR(100) NULL,
  status               VARCHAR(20) NOT NULL DEFAULT 'disiapkan',
  total                DECIMAL(12,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS detail_pemesanan_kuliner (
  id_detail            INT AUTO_INCREMENT PRIMARY KEY,
  id_pemesanan_kuliner INT NOT NULL,
  id_produk            INT NOT NULL,
  nama_produk          VARCHAR(100) NOT NULL,
  harga                DECIMAL(12,2) NOT NULL,
  jumlah               INT NOT NULL,
  status               VARCHAR(20) NOT NULL DEFAULT 'disiapkan',
  CONSTRAINT fk_detail_kuliner_pesanan FOREIGN KEY (id_pemesanan_kuliner)
    REFERENCES pemesanan_kuliner(id_pemesanan_kuliner),
  CONSTRAINT fk_detail_kuliner_produk FOREIGN KEY (id_produk)
    REFERENCES produk(id_produk)
);

-- Database lama: tambahkan status per item tenant jika kolom belum ada.
ALTER TABLE detail_pemesanan_kuliner
  ADD COLUMN IF NOT EXISTS status VARCHAR(20) NOT NULL DEFAULT 'disiapkan';

-- Sinkronkan status pesanan lama agar detail yang sudah ada ikut status induknya.
UPDATE detail_pemesanan_kuliner d
JOIN pemesanan_kuliner pk ON pk.id_pemesanan_kuliner = d.id_pemesanan_kuliner
SET d.status = pk.status;
