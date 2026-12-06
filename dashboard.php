<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';
require_login();

$info = role_info();
$akun = db_one("SELECT email, role, status_akun, created_at FROM akun WHERE id_akun = ?", [$_SESSION['id_akun']]);

$menu = [];
if (role() === 'admin') {
    $menu = [
        ['🎤', 'Kelola Artis', 'Tambah, edit, hapus artis & upload foto', 'admin/master.php?e=artis'],
        ['🏟️', 'Kelola Panggung', 'Atur nama panggung dan lokasinya', 'admin/master.php?e=panggung'],
        ['🗓️', 'Kelola Jadwal', 'Susun artis, panggung, tanggal & jam', 'admin/master.php?e=jadwal'],
        ['🎟️', 'Kelola Tiket', 'Atur harga dan kuota tiket', 'admin/master.php?e=tiket'],
        ['💳', 'Pesanan & Pembayaran', 'Lihat pesanan dan ubah status bayar', 'admin/pesanan.php'],
        ['🌐', 'Lihat Beranda', 'Cek tampilan festival untuk pengunjung', 'index.php'],
    ];
} elseif (role() === 'tenant') {
    $pendingKuliner = 0;
    if (!empty($_SESSION['id_tenant'])
        && db_one("SHOW TABLES LIKE 'pemesanan_kuliner'")
        && db_one("SHOW TABLES LIKE 'detail_pemesanan_kuliner'")) {
        $statusColumnAda = (bool)db_one("SHOW COLUMNS FROM detail_pemesanan_kuliner LIKE 'status'");
        $whereStatus = $statusColumnAda
            ? "d.status = 'disiapkan'"
            : "pk.status = 'disiapkan'";
        $rowPending = db_one("
            SELECT COUNT(DISTINCT pk.id_pemesanan_kuliner) AS n
            FROM pemesanan_kuliner pk
            JOIN detail_pemesanan_kuliner d ON d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
            JOIN produk pr ON pr.id_produk = d.id_produk
            WHERE pr.id_tenant = ? AND $whereStatus
        ", [(int)$_SESSION['id_tenant']]);
        $pendingKuliner = (int)($rowPending['n'] ?? 0);
    }
    $descPesanan = $pendingKuliner > 0
        ? $pendingKuliner . ' pesanan perlu disiapkan — cek & ubah status'
        : 'Pantau pre-order kuliner & ubah status siap diambil';

    $menu = [
        ['🧾', 'Pesanan Masuk', $descPesanan, 'tenant/pesanan.php'],
        ['🍽️', 'Kategori Saya', 'Buat, edit, hapus kategori kuliner', 'tenant/kategori.php'],
        ['🍜', 'Produk Saya', 'Tambah, edit, hapus menu kuliner', 'tenant/produk.php'],
        ['🛒', 'Bazar Kuliner', 'Lihat produkmu di halaman publik', 'kuliner.php'],
        ['🏠', 'Beranda Festival', 'Lihat jadwal & tiket festival', 'index.php'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($info['panel']) ?> — BNEAT</title>
    <link rel="stylesheet" href="layout/style.css?v=51">
    <link rel="icon" type="image/png" href="layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap dash-page">
        <section class="dash-hero role-<?= e($info['key']) ?>">
            <div class="dash-hero-top">
                <div>
                    <span class="eyebrow"><span class="dot"></span> Area <?= e(strtoupper($info['label'])) ?></span>
                    <h1><?= e($info['panel']) ?></h1>
                    <p><?= e($info['deskripsi']) ?></p>
                </div>
                <span class="role-badge role-<?= e($info['key']) ?>"><?= e($info['label']) ?></span>
            </div>
            <div class="dash-stats">
                <div><small>Email</small><b><?= e($akun['email'] ?? '-') ?></b></div>
                <div><small>Status akun</small><b><?= e($akun['status_akun'] ?? '-') ?></b></div>
                <div><small>Bergabung</small><b><?= e($akun['created_at'] ?? '-') ?></b></div>
                <?php if (role() === 'tenant'): ?>
                    <div><small>Nama tenant</small><b><?= e($_SESSION['nama_tenant'] ?? '-') ?></b></div>
                <?php endif; ?>
            </div>
        </section>

        <div class="dash-heading">
            <div>
                <h2>Menu <?= e($info['label']) ?></h2>
                <p class="section-sub">Pilih menu di bawah untuk mulai mengelola.</p>
            </div>
        </div>

        <div class="dash-menu">
            <?php foreach ($menu as $m): ?>
                <a class="dash-card" href="<?= e($m[3]) ?>">
                    <span class="dash-icon" aria-hidden="true"><?= $m[0] ?></span>
                    <span class="dash-card-body">
                        <b><?= e($m[1]) ?></b>
                        <small><?= e($m[2]) ?></small>
                    </span>
                    <span class="dash-arrow" aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>
</body>
</html>
