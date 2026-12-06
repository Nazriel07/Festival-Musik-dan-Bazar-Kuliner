-- Import ke database: beat_and_eat
CREATE DATABASE IF NOT EXISTS beat_and_eat DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE beat_and_eat;

-- ============================================================
-- ERD Festival/Tiket - VERSI B
-- Login hanya untuk Tenant & Admin. Pengunjung = guest (tanpa akun).
-- Password disimpan apa adanya (plain text).
-- ============================================================

CREATE TABLE akun (
  id_akun       INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password      VARCHAR(100) NOT NULL,
  role          ENUM('tenant','admin') NOT NULL,
  status_akun   VARCHAR(20) NOT NULL DEFAULT 'aktif',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Contoh akun admin:
-- INSERT INTO akun (email, password, role) VALUES ('admin@festival.com', 'admin123', 'admin');

CREATE TABLE pengunjung (
  id_pengunjung INT AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(100) NOT NULL,
  no_hp         VARCHAR(20) NULL
);

CREATE TABLE tiket (
  id_tiket   INT AUTO_INCREMENT PRIMARY KEY,
  nama_tiket VARCHAR(50) NOT NULL,
  harga      DECIMAL(12,2) NOT NULL,
  kuota      INT NOT NULL
);

CREATE TABLE artis (
  id_artis   INT AUTO_INCREMENT PRIMARY KEY,
  nama_artis VARCHAR(100) NOT NULL,
  genre      VARCHAR(50) NOT NULL,
  asal       VARCHAR(100) NULL,
  foto       VARCHAR(255) NULL
);

-- ============================================================
-- Spotlight headliner (kartu di beranda, diatur dari admin)
-- ============================================================
CREATE TABLE IF NOT EXISTS spotlight (
  id_spotlight INT AUTO_INCREMENT PRIMARY KEY,
  judul        VARCHAR(100) NOT NULL,
  subjudul     VARCHAR(150) NULL,
  hari         VARCHAR(30)  NULL,
  jam          VARCHAR(30)  NULL,
  panggung     VARCHAR(100) NULL,
  booth        VARCHAR(100) NULL,
  rating       VARCHAR(20)  NULL,
  status_antrian VARCHAR(50) NULL,
  estimasi     VARCHAR(50)  NULL,
  foto         VARCHAR(255) NULL,
  popularitas  INT NOT NULL DEFAULT 0,
  aktif        TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE panggung (
  id_panggung   INT AUTO_INCREMENT PRIMARY KEY,
  nama_panggung VARCHAR(50) NOT NULL,
  lokasi        VARCHAR(100) NOT NULL
);

-- Tenant wajib punya akun (1:1), makanya id_akun UNIQUE + NOT NULL
CREATE TABLE tenant (
  id_tenant   INT AUTO_INCREMENT PRIMARY KEY,
  id_akun     INT NOT NULL UNIQUE,
  nama_tenant VARCHAR(100) NOT NULL,
  kontak      VARCHAR(50) NOT NULL,
  CONSTRAINT fk_tenant_akun FOREIGN KEY (id_akun) REFERENCES akun(id_akun)
);

-- Kategori kuliner dimiliki per tenant (tiap tenant buat kategori sendiri)
CREATE TABLE kategori_kuliner (
  id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
  id_tenant     INT NOT NULL,
  nama_kategori VARCHAR(50) NOT NULL,
  CONSTRAINT fk_kategori_tenant FOREIGN KEY (id_tenant) REFERENCES tenant(id_tenant)
);

CREATE TABLE pemesanan (
  id_pemesanan      INT AUTO_INCREMENT PRIMARY KEY,
  tanggal_pemesanan DATETIME NOT NULL,
  id_pengunjung     INT NOT NULL,
  CONSTRAINT fk_pemesanan_pengunjung FOREIGN KEY (id_pengunjung)
    REFERENCES pengunjung(id_pengunjung)
);

CREATE TABLE pembayaran (
  id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
  id_pemesanan  INT NOT NULL,
  tanggal_bayar DATETIME NOT NULL,
  metode        VARCHAR(20) NOT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'belum',
  CONSTRAINT fk_pembayaran_pemesanan FOREIGN KEY (id_pemesanan)
    REFERENCES pemesanan(id_pemesanan)
);

CREATE TABLE detail_pemesanan (
  id_detail    INT AUTO_INCREMENT PRIMARY KEY,
  id_pemesanan INT NOT NULL,
  id_tiket     INT NOT NULL,
  jumlah       INT NOT NULL,
  harga_pesan  DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_detail_pemesanan FOREIGN KEY (id_pemesanan)
    REFERENCES pemesanan(id_pemesanan),
  CONSTRAINT fk_detail_tiket FOREIGN KEY (id_tiket)
    REFERENCES tiket(id_tiket)
);

CREATE TABLE jadwal_acara (
  id_jadwal   INT AUTO_INCREMENT PRIMARY KEY,
  id_artis    INT NOT NULL,
  id_panggung INT NOT NULL,
  tanggal     DATE NOT NULL,
  jam_mulai   TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  CONSTRAINT fk_jadwal_artis FOREIGN KEY (id_artis)
    REFERENCES artis(id_artis),
  CONSTRAINT fk_jadwal_panggung FOREIGN KEY (id_panggung)
    REFERENCES panggung(id_panggung)
);

CREATE TABLE produk (
  id_produk   INT AUTO_INCREMENT PRIMARY KEY,
  id_tenant   INT NOT NULL,
  id_kategori INT NOT NULL,
  nama_produk VARCHAR(100) NOT NULL,
  harga       DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_produk_tenant FOREIGN KEY (id_tenant)
    REFERENCES tenant(id_tenant),
  CONSTRAINT fk_produk_kategori FOREIGN KEY (id_kategori)
    REFERENCES kategori_kuliner(id_kategori)
);

-- ============================================================
-- Pre-order kuliner (keranjang checkout)
-- ============================================================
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
  CONSTRAINT fk_detail_kuliner_pesanan FOREIGN KEY (id_pemesanan_kuliner)
    REFERENCES pemesanan_kuliner(id_pemesanan_kuliner),
  CONSTRAINT fk_detail_kuliner_produk FOREIGN KEY (id_produk)
    REFERENCES produk(id_produk)
);
