# BNEAT — Music Festival & Culinary Bazaar

**BNEAT** (*Beat and Eat*) adalah aplikasi web manajemen festival musik dan bazar kuliner berbasis **PHP** dan **MySQL/MariaDB**. Sistem ini menggabungkan informasi jadwal konser, pembelian tiket festival tanpa perlu login, pre-order bazar kuliner lintas tenant, serta panel operasional untuk **Admin** dan **Tenant**.

---

## Arsitektur & Teknologi

- **Backend:** PHP (prosedural dengan *prepared statements* `mysqli` melalui helper `db_all`, `db_one`, `db_exec` di `service/helpers.php`).
- **Database:** MySQL / MariaDB (`beat_and_eat`).
- **Frontend:** HTML5, CSS3 (`layout/style.css`) dengan tema gelap (*dark festival theme*), responsif untuk desktop, tablet, dan HP (dilengkapi *burger menu* pada layar `<= 960px`), serta JavaScript *vanilla* untuk interaktivitas UI (countdown acara, pratinjau/filter, dan navigasi).
- **Autentikasi & Session:** Berbasis `$_SESSION` PHP untuk akses panel **Admin** dan **Tenant**, serta keranjang kuliner berbasis session untuk pengunjung.

---

## Pembagian Aktor & Fitur Sistem

### 1. Pengunjung (Tanpa Login)
Pengunjung dapat mengakses seluruh layanan publik langsung tanpa membuat akun:
- **Beranda (`index.php`):** Menampilkan *hero section* dengan *countdown* menuju hari festival, lineup artis utama beserta pratinjau jadwal panggung, tabel jadwal lengkap, daftar jenis tiket, serta teaser menu bazar kuliner.
- **Pembelian Tiket (`beli.php`):** Pengunjung memilih jenis tiket, jumlah, metode pembayaran, serta mengisi data diri (nama & email) untuk membuat pesanan tiket dan menerbitkan kode pesanan.
- **Bazar Kuliner & Pre-Order (`kuliner.php`):** Pengunjung dapat mencari menu (`?q=...`), memfilter berdasarkan kategori/tenant, menambahkan menu ke keranjang (`$_SESSION['keranjang']`), memilih waktu pengambilan di booth, dan melakukan checkout pre-order.
- **Cek Status Pesanan (`cek_pesanan.php`):** Pengunjung dapat mengecek status pemesanan & pembayaran tiket berdasarkan email atau kode pesanan.

### 2. Tenant Kuliner (`role = 'tenant'`)
Tenant mengelola lapak/produk kuliner mereka secara mandiri:
- **Registrasi & Login (`register.php`, `login.php`):** Pendaftaran akun tenant baru maupun masuk ke sistem.
- **Panel Tenant (`dashboard.php`):** Ringkasan navigasi cepat menuju fitur pengelolaan tenant.
- **Kategori Saya (`tenant/kategori.php`):** Mengelola kategori produk kuliner milik tenant.
- **Produk Saya (`tenant/produk.php`):** Menambah, mengubah, dan menghapus menu makanan/minuman beserta harga dan stok.
- **Pesanan Masuk (`tenant/pesanan.php`):** Melihat daftar pesanan kuliner yang masuk ke tenant, memfilter status pesanan (`disiapkan`, `siap_diambil`, dll.), memantau statistik omzet, serta memperbarui status penyiapan pesanan.

### 3. Admin Festival (`role = 'admin'`)
Admin bertugas mengelola data master acara dan verifikasi transaksi tiket:
- **Panel Admin (`dashboard.php`):** Pusat navigasi operasional admin.
- **Kelola Data Master (`admin/master.php`):** Operasi CRUD terpusat (berbasis *whitelist* entitas) untuk mengelola `tiket`, `artis` (termasuk upload foto lineup ke `assets/artis/`), `panggung`, `jadwal_acara`, `tenant`, dan `produk`.
- **Kelola Pesanan Tiket (`admin/pesanan.php`):** Memantau seluruh pesanan tiket pengunjung dan memperbarui status pembayaran/pemesanan.

---

## Struktur Direktori

```text
Bneat/
├── admin/
│   ├── master.php          # CRUD data master (tiket, artis, panggung, jadwal, tenant, produk)
│   └── pesanan.php         # Manajemen & konfirmasi pesanan tiket
├── assets/
│   ├── artis/              # Foto artis lineup
│   └── spotlight/          # Aset visual tambahan
├── layout/
│   ├── header.html         # Header, navbar responsif (burger menu), flash message
│   ├── footer.html         # Footer situs
│   ├── style.css           # Stylesheet utama & aturan responsif
│   ├── icon.png            # Ikon brand
│   └── logo.png            # Logo BNEAT
├── service/
│   ├── database.php        # Koneksi MySQLi ke database beat_and_eat & inisialisasi session
│   └── helpers.php         # Helper query DB, autentikasi/role guard, flash message, sanitasi
├── sql/
│   ├── beat_and_eat.sql    # Skema lengkap tabel database
│   ├── kuliner.sql         # Skema tabel pemesanan kuliner
│   ├── seed.sql            # Data awal (sample data)
│   └── artis_foto.sql      # Data path foto artis
├── tenant/
│   ├── kategori.php        # Manajemen kategori kuliner tenant
│   ├── produk.php          # Manajemen menu/produk tenant
│   └── pesanan.php         # Daftar & pembaruan status pesanan masuk tenant
├── beli.php                # Halaman pemesanan tiket festival
├── cek_pesanan.php         # Halaman pelacakan status pesanan tiket
├── dashboard.php           # Dashboard utama Admin & Tenant
├── index.php               # Halaman utama (landing, lineup, jadwal, tiket, teaser kuliner)
├── kuliner.php             # Halaman bazar kuliner, keranjang, dan checkout pre-order
├── login.php               # Halaman login Admin & Tenant
├── logout.php              # Proses keluar (hapus session)
└── register.php            # Halaman pendaftaran akun Tenant
```

---

## Struktur Database (`beat_and_eat`)

Skema database utama berada di `sql/beat_and_eat.sql` dan `sql/kuliner.sql`, terdiri dari tabel-tabel berikut:

- **Manajemen Akun & Peran:** `akun`, `pengunjung`, `tenant`
- **Acara & Lineup:** `artis`, `panggung`, `jadwal_acara`
- **Ticketing:** `tiket`, `pemesanan`, `detail_pemesanan`, `pembayaran`
- **Bazar Kuliner:** `kategori_kuliner`, `produk`, `pemesanan_kuliner`, `detail_pemesanan_kuliner`

---

## Cara Menjalankan di Lokal

1. Pastikan web server (Apache/Nginx + PHP) dan MySQL/MariaDB sudah berjalan, serta letakkan folder project di document root (misalnya `/srv/http/Bneat` atau `htdocs/Bneat`).
2. Buat database bernama `beat_and_eat`, lalu import file SQL secara berurutan:
   - `sql/beat_and_eat.sql`
   - `sql/seed.sql` (opsional, untuk data awal)
3. Sesuaikan konfigurasi koneksi database pada `service/database.php` (`$hostname`, `$username`, `$password`, `$database_name`).
4. Akses aplikasi melalui browser, misalnya `http://localhost/Bneat/`.
