<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('admin', $BASE);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pembayaran'])) {
    $status = $_POST['status'] === 'lunas' ? 'lunas' : 'belum';
    db_exec(
        "UPDATE pembayaran SET status = ?, tanggal_bayar = NOW() WHERE id_pembayaran = ?",
        [$status, $_POST['id_pembayaran']]
    );
    set_flash('Status pembayaran diperbarui.', 'success');
    redirect('pesanan.php');
}

$pesanan = db_all("
    SELECT p.*, peng.nama, peng.email, b.id_pembayaran, b.metode, b.status, b.tanggal_bayar
    FROM pemesanan p
    JOIN pengunjung peng ON peng.id_pengunjung = p.id_pengunjung
    LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
    ORDER BY p.id_pemesanan DESC
");

$detail = [];
if (isset($_GET['id'])) {
    $detail = db_all("
        SELECT d.jumlah, d.harga_pesan, t.nama_tiket
        FROM detail_pemesanan d
        JOIN tiket t ON t.id_tiket = d.id_tiket
        WHERE d.id_pemesanan = ?
    ", [$_GET['id']]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan &amp; Pembayaran</title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=41">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Pesanan &amp; Pembayaran</h2>

        <?php if (!$pesanan): ?>
            <p>Belum ada pesanan.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr><th>ID</th><th>Pengunjung</th><th>Tanggal</th><th>Metode</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pesanan as $p): ?>
                        <tr>
                            <td>#<?= (int)$p['id_pemesanan'] ?></td>
                            <td><?= e($p['nama']) ?><br><small><?= e($p['email']) ?></small></td>
                            <td><?= e($p['tanggal_pemesanan']) ?></td>
                            <td><?= e($p['metode'] ?? '-') ?></td>
                            <td>
                                <?php if ($p['id_pembayaran']): ?>
                                    <span class="badge badge-<?= e($p['status']) ?>"><?= e($p['status']) ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><a class="btn btn-sm" href="?id=<?= (int)$p['id_pemesanan'] ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (isset($_GET['id'])): ?>
            <h3>Rincian Pesanan #<?= (int)$_GET['id'] ?></h3>
            <?php if ($detail): ?>
                <table>
                    <thead><tr><th>Tiket</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php $total = 0; foreach ($detail as $d): $sub = (int)$d['jumlah'] * (float)$d['harga_pesan']; $total += $sub; ?>
                            <tr>
                                <td><?= e($d['nama_tiket']) ?></td>
                                <td><?= (int)$d['jumlah'] ?></td>
                                <td>Rp <?= number_format((float)$d['harga_pesan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($sub, 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th colspan="3">Total</th><th>Rp <?= number_format($total, 0, ',', '.') ?></th></tr></tfoot>
                </table>
            <?php endif; ?>

            <?php
            $bayar = db_one("SELECT * FROM pembayaran WHERE id_pemesanan = ?", [$_GET['id']]);
            if ($bayar): ?>
                <form class="form-card" method="POST" action="">
                    <input type="hidden" name="id_pembayaran" value="<?= (int)$bayar['id_pembayaran'] ?>">
                    <label for="status">Ubah Status Pembayaran</label>
                    <select id="status" name="status">
                        <option value="belum" <?= $bayar['status'] === 'belum' ? 'selected' : '' ?>>belum</option>
                        <option value="lunas" <?= $bayar['status'] === 'lunas' ? 'selected' : '' ?>>lunas</option>
                    </select>
                    <button class="btn" type="submit">Simpan Status</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <?php include(__DIR__ . "/../layout/footer.html") ?>
</body>
</html>
