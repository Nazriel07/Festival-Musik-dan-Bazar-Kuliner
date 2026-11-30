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
    <title><?= e($info['panel']) ?></title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <section class="panel-banner role-<?= e($info['key']) ?>">
            <h1 style="margin:0 0 6px"><?= e($info['panel']) ?></h1>
            <p style="margin:0;opacity:.9"><?= e($info['deskripsi']) ?></p>
        </section>

        <div class="card">
            <p><b>Email:</b> <?= e($akun['email'] ?? '-') ?></p>
            <p><b>Role:</b> <span class="role-badge role-<?= e($info['key']) ?>"><?= e($info['label']) ?></span></p>
            <p><b>Status akun:</b> <?= e($akun['status_akun'] ?? '-') ?></p>
            <p><b>Bergabung:</b> <?= e($akun['created_at'] ?? '-') ?></p>
        </div>

        <?php if (role() === 'admin'): ?>
            <h2>Menu Admin</h2>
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
                    <p style="color:#777;font-size:.85rem">Ubah status pembayaran dari halaman pesanan.</p>
                </article>
            </div>

        <?php elseif (role() === 'tenant'): ?>
            <h2>Menu Tenant</h2>
            <div class="grid">
                <article class="card">
                    <h3>Kategori Saya</h3>
                    <p><a href="tenant/kategori.php">Buat / edit / hapus kategori kuliner</a></p>
                </article>
                <article class="card">
                    <h3>Produk Saya</h3>
                    <p><a href="tenant/produk.php">Tambah / edit / hapus produk</a></p>
                    <p><b>Nama tenant:</b> <?= e($_SESSION['nama_tenant'] ?? '-') ?></p>
                </article>
                <article class="card">
                    <h3>Lihat di Beranda</h3>
                    <p>Produk yang kamu tambahkan akan tampil di <a href="index.php#kuliner">Bazar Kuliner</a>.</p>
                </article>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
