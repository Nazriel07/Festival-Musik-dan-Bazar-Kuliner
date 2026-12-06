-- Migrasi: tambah kolom foto pada tabel artis (upload gambar dari admin)
-- Aman dijalankan berulang.
--   mysql -u root beat_and_eat < sql/artis_foto.sql
USE beat_and_eat;

SET @ada = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'beat_and_eat'
      AND TABLE_NAME = 'artis'
      AND COLUMN_NAME = 'foto'
);
SET @sql = IF(
    @ada = 0,
    'ALTER TABLE artis ADD COLUMN foto VARCHAR(255) NULL AFTER asal',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
