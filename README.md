# Festival-Musik-dan-Bazar-Kuliner

> Catatan: kode lama di file-file yang sudah ada (`index.php`, `login.php`, `register.php`,
> `dashboard.php`, `service/database.php`, `layout/header.html`, `layout/footer.html`)
> **sengaja disimpan sebagai komentar** di bagian atas masing-masing file. Jangan dihapus
> supaya bisa dibandingkan perubahannya.

## Setup

1. Pastikan Apache/PHP dan MySQL/MariaDB jalan.
2. Import schema:
   ```bash
   mysql -u root < sql/beat_and_eat.sql
   ```
   (file ini otomatis membuat dan memakai database `beat_and_eat`)
3. Akses di browser: `http://localhost/Tubes/`

Kredensial default:
- `root` / `` (kosong) — di `service/database.php`
- Admin dibuat manual:
  ```sql
  INSERT INTO akun (email, password, role) VALUES ('admin@festival.com', 'admin123', 'admin');
  ```
- Tenant daftar lewat halaman `register.php` (role = `tenant`).
- Pengunjung = **guest**, tidak perlu akun.

## Struktur

```
index.php             Beranda: jadwal acara, tiket, katalog kuliner
beli.php              Form + proses checkout tiket (transaksi DB)
cek_pesanan.php       Cek pesanan pakai kode + email
login.php             Login tenant/admin (tabel akun)
register.php          Daftar tenant (akun + tenant)
dashboard.php         Dashboard sesuai role
logout.php            Hapus session
service/database.php  Koneksi MySQL + session (kode lama di komentar)
service/helpers.php   Helper query, auth, flash message
layout/               Header, footer, CSS (kode lama di komentar)
tenant/kategori.php   CRUD kategori kuliner milik tenant
tenant/produk.php     CRUD produk milik tenant
admin/master.php      CRUD artis, panggung, jadwal, tiket
admin/pesanan.php     Lihat pesanan + ubah status pembayaran
sql/beat_and_eat.sql  Schema 12 tabel
```

## Catatan desain

- Password disimpan **plain text** (`password`) sesuai permintaan.
- Relasi `akun 1:1 tenant`; admin hanya berupa `role = 'admin'`.
- `pengunjung` tidak punya `id_akun` (guest checkout).
- `tiket` tidak diikat ke jadwal tertentu.
- `kategori_kuliner` dimiliki per tenant (`id_tenant FK`) — dibuat tenant, bukan admin.
- Pembelian tiket memakai transaksi: insert pengunjung → pemesanan → detail →
  kurangi kuota → pembayaran (status awal `belum`).
