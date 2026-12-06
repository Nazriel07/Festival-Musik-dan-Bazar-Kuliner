-- ============================================================
-- Data contoh untuk database beat_and_eat
-- ============================================================
USE beat_and_eat;

-- Akun: 1 admin, 2 tenant aktif, 1 akun nonaktif (uji status_akun)
INSERT IGNORE INTO akun (id_akun, email, password, role, status_akun, created_at) VALUES
  (1, 'admin@festival.com',  'admin123',   'admin',  'aktif',    '2026-12-01 08:00:00'),
  (2, 'kopi@bazar.com',      'tenant123',  'tenant', 'aktif',    '2026-12-01 09:00:00'),
  (3, 'dapur@bazar.com',     'tenant123',  'tenant', 'aktif',    '2026-12-01 09:10:00'),
  (4, 'nonaktif@festival.com','password123','tenant','nonaktif', '2026-12-01 09:20:00');

-- Tenant (1:1 dengan akun)
INSERT IGNORE INTO tenant (id_tenant, id_akun, nama_tenant, kontak) VALUES
  (1, 2, 'Kopi Senja',       '0812-3456-7890'),
  (2, 3, 'Dapur Nusantara',  '0813-9876-5432');

-- Kategori kuliner milik masing-masing tenant
INSERT IGNORE INTO kategori_kuliner (id_kategori, id_tenant, nama_kategori) VALUES
  (1, 1, 'Minuman'),
  (2, 1, 'Makanan Ringan'),
  (3, 2, 'Makanan Berat'),
  (4, 2, 'Dessert');

-- Produk bazar
INSERT IGNORE INTO produk (id_produk, id_tenant, id_kategori, nama_produk, harga) VALUES
  (1, 1, 1, 'Kopi Susu Gula Aren', 18000.00),
  (2, 1, 1, 'Teh Tarik',           12000.00),
  (3, 1, 2, 'Pisang Goreng',       10000.00),
  (4, 2, 3, 'Nasi Rendang',        35000.00),
  (5, 2, 3, 'Ayam Bakar',          32000.00),
  (6, 2, 4, 'Kue Lapis',           15000.00);

-- Artis & panggung
INSERT IGNORE INTO artis (id_artis, nama_artis, genre, asal) VALUES
  (1, 'Tulus',             'Pop',  'Bukittinggi'),
  (2, 'Rex Orange County', 'Pop',  'Bandung'),
  (3, 'YOASOBI',           'Rock', 'Jakarta'),
  (4, 'Isyana Sarasvati',  'Pop',  'Bandung');

INSERT IGNORE INTO panggung (id_panggung, nama_panggung, lokasi) VALUES
  (1, 'Panggung Utama',  'Festival Ground'),
  (2, 'Panggung Bazar',  'Area Kuliner'),
  (3, 'Panggung Akustik','Taman Selatan');

INSERT IGNORE INTO jadwal_acara (id_jadwal, id_artis, id_panggung, tanggal, jam_mulai, jam_selesai) VALUES
  (1, 1, 1, '2026-12-19', '16:00:00', '18:00:00'),
  (2, 2, 1, '2026-12-19', '19:00:00', '21:00:00'),
  (3, 3, 3, '2026-12-20', '15:00:00', '17:00:00'),
  (4, 4, 2, '2026-12-20', '18:00:00', '20:00:00');

-- Tiket (kuota sudah dikurangi 2 + 1 untuk pesanan contoh di bawah)
INSERT IGNORE INTO tiket (id_tiket, nama_tiket, harga, kuota) VALUES
  (1, 'Tiket Harian',  50000.00, 198),
  (2, 'Tiket 2 Hari',  90000.00,  99),
  (3, 'Tiket VIP',    150000.00,  50);

-- Pengunjung = guest (tanpa akun)
INSERT IGNORE INTO pengunjung (id_pengunjung, nama, email, no_hp) VALUES
  (1, 'Budi Santoso', 'budi@example.com', '0812-1111-2222'),
  (2, 'Siti Aminah',  'siti@example.com', '0813-3333-4444');

-- Pesanan contoh
INSERT IGNORE INTO pemesanan (id_pemesanan, tanggal_pemesanan, id_pengunjung) VALUES
  (1, '2026-12-01 10:15:00', 1),
  (2, '2026-12-02 14:30:00', 2);

INSERT IGNORE INTO detail_pemesanan (id_detail, id_pemesanan, id_tiket, jumlah, harga_pesan) VALUES
  (1, 1, 1, 2, 50000.00),
  (2, 2, 2, 1, 90000.00);

INSERT IGNORE INTO pembayaran (id_pembayaran, id_pemesanan, tanggal_bayar, metode, status) VALUES
  (1, 1, '2026-12-01 10:30:00', 'transfer', 'lunas'),
  (2, 2, '2026-12-02 14:30:00', 'qris',     'belum');
