<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$kode = trim($_GET['kode'] ?? '');
$email = trim($_GET['email'] ?? '');
$pesanan = null;
$items = [];

if ($kode !== '' && $email !== '') {
    $pesanan = db_one("
        SELECT p.*, peng.nama, peng.email, peng.no_hp,
               b.id_pembayaran, b.metode, b.status, b.tanggal_bayar
        FROM pemesanan p
        JOIN pengunjung peng ON peng.id_pengunjung = p.id_pengunjung
        LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
        WHERE p.id_pemesanan = ? AND peng.email = ?
    ", [$kode, $email]);

    if ($pesanan) {
        $items = db_all("
            SELECT d.jumlah, d.harga_pesan, t.nama_tiket
            FROM detail_pemesanan d
            JOIN tiket t ON t.id_tiket = d.id_tiket
            WHERE d.id_pemesanan = ?
        ", [$kode]);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Pesanan</title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Cek Status Pesanan</h2>
        <p>Masukkan kode pesanan dan email yang dipakai saat membeli.</p>

        <form class="form-card" method="GET" action="">
            <label for="kode">Kode Pesanan</label>
            <input id="kode" name="kode" required value="<?= e($kode) ?>" placeholder="contoh: 3">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= e($email) ?>">

            <button class="btn" type="submit">Cek Pesanan</button>
        </form>

        <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($kode !== '' || $email !== '')): ?>
            <?php if (!$pesanan): ?>
                <div class="flash flash-error">Pesanan tidak ditemukan. Cek kembali kode dan email.</div>
            <?php else: ?>
                <h3>Pesanan #<?= (int)$pesanan['id_pemesanan'] ?></h3>
                <div class="card">
                    <p><b>Nama:</b> <?= e($pesanan['nama']) ?></p>
                    <p><b>Email:</b> <?= e($pesanan['email']) ?></p>
                    <p><b>Tanggal pesan:</b> <?= e($pesanan['tanggal_pemesanan']) ?></p>
                    <p><b>Metode:</b> <?= e($pesanan['metode'] ?? '-') ?></p>
                    <p><b>Status bayar:</b>
                        <?php $st = $pesanan['status'] ?? 'belum'; ?>
                        <span class="badge badge-<?= e($st) ?>"><?= e($st) ?></span>
                    </p>
                </div>

                <h3>Rincian Tiket</h3>
                <table>
                    <thead><tr><th>Tiket</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php $total = 0; foreach ($items as $it): $sub = (int)$it['jumlah'] * (float)$it['harga_pesan']; $total += $sub; ?>
                            <tr>
                                <td><?= e($it['nama_tiket']) ?></td>
                                <td><?= (int)$it['jumlah'] ?></td>
                                <td>Rp <?= number_format((float)$it['harga_pesan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th colspan="3">Total</th><th>Rp <?= number_format($total, 0, ',', '.') ?></th></tr></tfoot>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </main>

</body>
</html>
