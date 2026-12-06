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
	<title>Document</title>
</head>
<body>
	<h1>halloo</h1>
</body>
</html>
============================================================
*/

require_once __DIR__ . '/service/helpers.php';
$BASE = '';
require_login();

$info = role_info();
$akun = db_one("SELECT email, role, status_akun, created_at FROM akun WHERE id_akun = ?", [$_SESSION['id_akun']]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($info['panel']) ?> — BNEAT '26</title>
    <link rel="stylesheet" href="layout/style.css?v=31">
    <link rel="icon" type="image/png" href="layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <section class="panel-banner role-<?= e($info['key']) ?>">
            <h1><?= e($info['panel']) ?></h1>
            <p><?= e($info['deskripsi']) ?></p>
        </section>

        <div class="card">
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px">
                <div><span class="small muted">Email</span><b style="display:block"><?= e($akun['email'] ?? '-') ?></b></div>
                <div><span class="small muted">Role</span><div style="margin-top:4px"><span class="role-badge role-<?= e($info['key']) ?>"><?= e($info['label']) ?></span></div></div>
                <div><span class="small muted">Status akun</span><b style="display:block"><?= e($akun['status_akun'] ?? '-') ?></b></div>
                <div><span class="small muted">Bergabung</span><b style="display:block"><?= e($akun['created_at'] ?? '-') ?></b></div>
            </div>
        </div>

        <?php if (role() === 'admin'): ?>
            <h2 style="margin-top:30px">Menu Admin</h2>
            <div class="grid">
                <article class="card">
                    <h3>Data Master</h3>
                    <p><a href="admin/master.php?e=artis">Kelola Artis</a></p>
                    <p><a href="admin/master.php?e=panggung">Kelola Panggung</a></p>
                    <p><a href="admin/master.php?e=jadwal">Kelola Jadwal Acara</a></p>
                    <p><a href="admin/master.php?e=tiket">Kelola Tiket</a></p>
                </article>
                <article class="card">
                    <h3>Transaksi</h3>
                    <p><a href="admin/pesanan.php">Lihat Pesanan &amp; Pembayaran</a></p>
                    <p class="small muted">Ubah status pembayaran dari halaman pesanan.</p>
                </article>
                <article class="card">
                    <h3>Halaman Publik</h3>
                    <p><a href="index.php">Lihat Beranda Festival</a></p>
                    <p><a href="kuliner.php">Lihat Bazar Kuliner</a></p>
                </article>
            </div>

        <?php elseif (role() === 'tenant'): ?>
            <h2 style="margin-top:30px">Menu Tenant</h2>
            <div class="grid">
                <article class="card">
                    <h3>Kategori Saya</h3>
                    <p><a href="tenant/kategori.php">Buat / edit / hapus kategori kuliner</a></p>
                </article>
                <article class="card">
                    <h3>Produk Saya</h3>
                    <p><a href="tenant/produk.php">Tambah / edit / hapus produk</a></p>
                    <p class="small">Nama tenant: <b><?= e($_SESSION['nama_tenant'] ?? '-') ?></b></p>
                </article>
                <article class="card">
                    <h3>Lihat di Beranda</h3>
                    <p>Produk yang kamu tambahkan tampil di <a href="kuliner.php">Bazar Kuliner</a>.</p>
                </article>
            </div>
        <?php endif; ?>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>
</body>
</html>
