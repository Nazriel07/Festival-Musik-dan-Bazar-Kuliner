<?php
/*
============================================================
KODE LAMA (ARSIP - JANGAN DIHAPUS)
Disimpan sebagai komentar supaya bisa dilihat perubahannya.
============================================================
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<title>Festival</title>
</head>
<body>
    <?php include "layout/header.html"?>

    <main>
        <p>Halo Selamat datang di website kami</p>
        <p>
            sada
        </p>
    </main>	

    <?php include "layout/footer.html"?>
</body>
</html>
============================================================
*/

require_once __DIR__ . '/service/helpers.php';
$BASE = '';
$info = role_info();

$artis   = db_all("SELECT * FROM artis ORDER BY id_artis DESC LIMIT 6");
$panggung = db_all("SELECT * FROM panggung ORDER BY id_panggung");
$jadwal  = db_all("
    SELECT j.*, a.nama_artis, p.nama_panggung
    FROM jadwal_acara j
    JOIN artis a ON a.id_artis = j.id_artis
    JOIN panggung p ON p.id_panggung = j.id_panggung
    ORDER BY j.tanggal, j.jam_mulai
");
$tiket   = db_all("SELECT * FROM tiket ORDER BY id_tiket");
$kuliner = db_all("
    SELECT pr.*, t.nama_tenant, k.nama_kategori
    FROM produk pr
    JOIN tenant t ON t.id_tenant = pr.id_tenant
    JOIN kategori_kuliner k ON k.id_kategori = pr.id_kategori
    ORDER BY k.nama_kategori, pr.nama_produk
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Festival Musik &amp; Bazar Kuliner</title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap">
        <section class="hero">
            <h1>Festival Musik &amp; Bazar Kuliner</h1>
            <p>Lihat jadwal acara, pesan tiket, dan jelajahi jajanan dari tenant bazar.</p>
        </section>

        <section id="cara">
            <h2>Cara Pesan Tiket</h2>
            <div class="card">
                <ol class="langkah">
                    <li>Pilih tiket di bagian <b>Tiket</b>, lalu klik <b>Beli Tiket</b>.</li>
                    <li>Isi nama, email, jumlah tiket, dan metode pembayaran.</li>
                    <li>Setelah berhasil, catat <b>kode pesanan</b> yang muncul.</li>
                    <li>Buka menu <b>Cek Pesanan</b>, masukkan kode + email untuk melihat status bayar.</li>
                </ol>
                <p style="color:#777;font-size:.85rem;margin-bottom:0">
                    Pengunjung tidak perlu daftar/akun — cukup pakai email saat membeli.
                </p>
            </div>
        </section>

        <section id="acara">
            <h2>Jadwal Acara
                <?php if (is_login() && role() === 'admin'): ?>
                    <a class="btn btn-sm" href="admin/master.php?e=jadwal">Tambah Jadwal</a>
                <?php endif; ?>
            </h2>
            <?php if (!$jadwal): ?>
                <div class="kosong">Belum ada jadwal acara.</div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($jadwal as $j): ?>
                        <article class="card">
                            <h3><?= e($j['nama_artis']) ?></h3>
                            <p>📅 <?= e($j['tanggal']) ?> &nbsp; ⏰ <?= e($j['jam_mulai']) ?> - <?= e($j['jam_selesai']) ?></p>
                            <p>📍 <?= e($j['nama_panggung']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section id="tiket">
            <h2>Tiket
                <?php if (is_login() && role() === 'admin'): ?>
                    <a class="btn btn-sm" href="admin/master.php?e=tiket">Tambah / Kelola Tiket</a>
                <?php endif; ?>
            </h2>
            <?php if (!$tiket): ?>
                <div class="kosong">
                    Belum ada tiket yang dijual.
                    <?php if (is_login() && role() === 'admin'): ?>
                        Klik tombol <b>Tambah / Kelola Tiket</b> di atas untuk membuat tiket baru.
                    <?php else: ?>
                        Tiket akan muncul di sini setelah admin menambahkannya.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($tiket as $t): ?>
                        <article class="card">
                            <h3><?= e($t['nama_tiket']) ?></h3>
                            <p class="harga">Rp <?= number_format((float)$t['harga'], 0, ',', '.') ?></p>
                            <p>Sisa kuota: <b><?= (int)$t['kuota'] ?></b></p>
                            <a class="btn" href="beli.php?id=<?= (int)$t['id_tiket'] ?>">Beli Tiket</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section id="kuliner">
            <h2>Bazar Kuliner
                <?php if (is_login() && role() === 'tenant'): ?>
                    <a class="btn btn-sm" href="tenant/kategori.php">Kelola Kategori</a>
                    <a class="btn btn-sm" href="tenant/produk.php">Kelola Produk Saya</a>
                <?php endif; ?>
            </h2>
            <?php if (!$kuliner): ?>
                <div class="kosong">
                    Belum ada produk kuliner.
                    <?php if (is_login() && role() === 'tenant'): ?>
                        Klik <b>Kelola Produk Saya</b> untuk menambah produk.
                    <?php elseif (!is_login()): ?>
                        Tenant bisa mendaftar lewat menu <b>Daftar Tenant</b>, lalu menambah produk.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($kuliner as $p): ?>
                        <article class="card">
                            <h3><?= e($p['nama_produk']) ?></h3>
                            <span class="badge"><?= e($p['nama_kategori']) ?></span>
                            <p class="harga">Rp <?= number_format((float)$p['harga'], 0, ',', '.') ?></p>
                            <p>Tenant: <?= e($p['nama_tenant']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
