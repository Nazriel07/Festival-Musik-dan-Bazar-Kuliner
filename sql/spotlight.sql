-- Tabel Spotlight untuk kartu Headliner di beranda
-- Aman dijalankan berulang.
--   mysql -u root beat_and_eat < sql/spotlight.sql
USE beat_and_eat;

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
