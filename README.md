# Sistem Informasi Manajemen Festival Musik dan Bazar Kuliner

Website Tubes Basis Data — implementasi dari ERD kelompok.

## Sumber desain

- ERD (draw.io): `C:\Users\jil\Documents\Jil\TUBES\BASDAT\Tubes.drawio`
- ERD (PDF): `C:\Users\jil\Documents\Jil\TUBES\BASDAT\ERD_Sistem Informasi Manajemen Festival Musik Dan Bazar Kuliner_Kelompok18.pdf`
- UI/UX (Figma PDF, file `Untitled.zip`): `UI/UX Bneat.pdf`, `Menu Login Bneat.pdf`,
  `Menu Regis Bneat.pdf`, `Menu Beli Tiket Bneat.pdf`, `Menu Kuliner Bneat.pdf`.
  Tema gelap BNEAT diterapkan di seluruh halaman lewat `layout/style.css`.
- Schema database: `sql/beat_and_eat.sql` → database `beat_and_eat` (MySQL Laragon)

## Setup

1. Pastikan Apache + MySQL Laragon berjalan.
2. Import schema:
   ```bash
   mysql -u root < sql/beat_and_eat.sql
   ```
   (file ini otomatis membuat dan memakai database `beat_and_eat`)
3. Isi data contoh (opsional, aman dijalankan berulang):
   ```bash
   mysql -u root beat_and_eat < sql/seed.sql
   ```
4. Jika database sudah ter-import sebelum fitur pre-order kuliner / foto artis ditambahkan,
   jalankan migrasi (aman dijalankan berulang, kolom & tabel sudah termasuk di schema baru):
   ```bash
   mysql -u root beat_and_eat < sql/kuliner.sql
   mysql -u root beat_and_eat < sql/artis_foto.sql
   ```
5. Folder `assets/artis/` harus bisa ditulis server web (chmod 775/777) karena dipakai upload foto artis.
6. Akses: `http://localhost/Tubes2/`

Kredensial koneksi: `root` / `` (kosong) di `service/database.php`.

### Akun dari data contoh

| Email | Password | Role | Status | Keterangan |
|---|---|---|---|---|
| `admin@festival.com` | `admin123` | admin | aktif | Kelola data master & pesanan |
| `kopi@bazar.com` | `tenant123` | tenant | aktif | Tenant "Kopi Senja" |
| `dapur@bazar.com` | `tenant123` | tenant | aktif | Tenant "Dapur Nusantara" |
| `nonaktif@festival.com` | `password123` | tenant | nonaktif | Contoh akun yang ditolak saat login |

Tenant baru bisa mendaftar lewat `register.php` (role = `tenant`), pengunjung adalah **guest** tanpa akun.

### Pesanan contoh (untuk `cek_pesanan.php`)

| Kode | Email | Status | Total |
|---|---|---|---|
| `1` | `budi@example.com` | lunas | Rp 100.000 (2 × Tiket Harian) |
| `2` | `siti@example.com` | belum | Rp 90.000 (1 × Tiket 2 Hari) |

## Pemetaan ERD → tabel → halaman website

| Entitas ERD | Tabel | Digunakan di |
|---|---|---|
| Pengunjung | `pengunjung` | `beli.php`, `cek_pesanan.php`, `admin/pesanan.php` |
| Pemesanan | `pemesanan` | `beli.php`, `cek_pesanan.php`, `admin/pesanan.php` |
| Pembayaran | `pembayaran` | `beli.php`, `cek_pesanan.php`, `admin/pesanan.php` |
| Detail_Pemesanan | `detail_pemesanan` | `beli.php`, `cek_pesanan.php`, `admin/pesanan.php` |
| Tiket | `tiket` | `index.php`, `beli.php`, `admin/master.php` |
| ARTIS | `artis` | `index.php`, `admin/master.php` |
| Panggung | `panggung` | `index.php`, `admin/master.php` |
| JADWAL_ACARA | `jadwal_acara` | `index.php`, `admin/master.php` |
| Akun | `akun` | `login.php`, `register.php`, `dashboard.php` |
| Tenant | `tenant` | `register.php`, `login.php`, `tenant/*.php` |
| Kategori_Kuliner | `kategori_kuliner` | `tenant/kategori.php`, `tenant/produk.php`, `index.php`, `kuliner.php` |
| Produk | `produk` | `tenant/produk.php`, `index.php`, `kuliner.php` |
| Pemesanan_Kuliner (tambahan) | `pemesanan_kuliner` | `kuliner.php` (checkout pre-order) |
| Detail_Pemesanan_Kuliner (tambahan) | `detail_pemesanan_kuliner` | `kuliner.php` (checkout pre-order) |

## Relasi & kardinalitas (sesuai ERD)

| Relasi | Kardinalitas | Implementasi |
|---|---|---|
| Pengunjung — Melakukan — Pemesanan | 1 : N | `id_pengunjung` FK di `pemesanan` |
| Pemesanan — Dibayar — Pembayaran | 1 : N | `id_pemesanan` FK di `pembayaran` |
| Pemesanan — Memiliki — Detail_Pemesanan | 1 : N | `id_pemesanan` FK di `detail_pemesanan` |
| Tiket — Dipesan — Detail_Pemesanan | 1 : N | `id_tiket` FK di `detail_pemesanan` |
| ARTIS — Tampil — JADWAL_ACARA | 1 : N | `id_artis` FK di `jadwal_acara` |
| Panggung — digunakan — JADWAL_ACARA | 1 : N | `id_panggung` FK di `jadwal_acara` |
| Akun — Memiliki Akun — Tenant | 1 : 1 | `id_akun` UNIQUE + FK di `tenant` |
| Tenant — Menjual — Produk | 1 : N | `id_tenant` FK di `produk` |
| Kategori_Kuliner — Mengelompokkan — Produk | 1 : N | `id_kategori` FK di `produk` |
| Tenant — Memiliki Kategori — Kategori_Kuliner | 1 : N | `id_tenant` FK di `kategori_kuliner` |

## Catatan implementasi

- Semua kolom ERD sudah terpetakan ke kolom tabel (nama dibedakan huruf besar/kecil saja).
- Password disimpan plain text sesuai ERD/ketentuan kelompok.
- Login hanya untuk `tenant` dan `admin`; akun dengan `status_akun` selain `aktif` ditolak.
- Checkout tiket memakai transaksi: insert `pengunjung` → `pemesanan` → `detail_pemesanan` →
  kurangi `kuota` `tiket` → insert `pembayaran` (status awal `belum`).
- Kode pesanan = `id_pemesanan`; cek status pakai kode + email pengunjung.
- Halaman `kuliner.php` memakai keranjang di `$_SESSION['keranjang']`. Checkout memakai transaksi:
  insert `pemesanan_kuliner` → insert tiap item ke `detail_pemesanan_kuliner`, lalu keranjang dikosongkan.
  Voucher kuliner otomatis Rp 15.000 untuk total minimal Rp 50.000.
- **Perubahan ERD:** entitas `ARTIS` bertambah atribut `foto` (VARCHAR(255), nullable) berisi path relatif
  file gambar, mis. `assets/artis/artis-261206-xxxx.jpg`. Kardinalitas/relasi ERD tidak berubah
  (ARTIS tetap 1:N dengan JADWAL_ACARA) — hanya atribut baru pada entitas ARTIS.
  Upload dikelola lewat `admin/master.php?e=artis`, jadi tidak perlu menambah gambar manual lewat kode.
- **Entitas baru `SPOTLIGHT`** (tabel `spotlight`) untuk kartu headliner di beranda: judul, subjudul,
  hari, jam, panggung, booth, rating, status antrean, estimasi, foto, popularitas, aktif.
  Diatur lewat `admin/spotlight.php`. Beranda menampilkan spotlight aktif dengan popularitas tertinggi.
  Tidak mengubah relasi entitas lain.
- Kode lama (sebelum ERD Versi B) sengaja disimpan sebagai komentar di beberapa file untuk perbandingan.
