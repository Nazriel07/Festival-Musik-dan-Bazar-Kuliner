<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('admin', $BASE);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_id'])) {
    $hapusId = (int)$_POST['hapus_id'];
    if ($hapusId > 0) {
        mysqli_begin_transaction($DB);
        try {
            $items = db_all("SELECT id_tiket, jumlah FROM detail_pemesanan WHERE id_pemesanan = ?", [$hapusId]);
            foreach ($items as $item) {
                db_exec(
                    "UPDATE tiket SET kuota = kuota + ? WHERE id_tiket = ?",
                    [(int)$item['jumlah'], (int)$item['id_tiket']]
                );
            }
            db_exec("DELETE FROM pembayaran WHERE id_pemesanan = ?", [$hapusId]);
            db_exec("DELETE FROM detail_pemesanan WHERE id_pemesanan = ?", [$hapusId]);
            db_exec("DELETE FROM pemesanan WHERE id_pemesanan = ?", [$hapusId]);
            mysqli_commit($DB);
            set_flash("Pesanan #$hapusId berhasil dihapus dan kuota tiket dikembalikan.", 'success');
        } catch (Throwable $err) {
            mysqli_rollback($DB);
            set_flash('Gagal menghapus pesanan: ' . $err->getMessage(), 'error');
        }
    }
    redirect('pesanan.php');
}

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
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=50">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Pesanan &amp; Pembayaran</h2>

        <?php if (!$pesanan): ?>
            <p>Belum ada pesanan.</p>
        <?php else: ?>
            <div class="table-wrap" style="margin-top:14px">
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
                            <td style="white-space:nowrap">
                                <a class="btn btn-sm" href="?id=<?= (int)$p['id_pemesanan'] ?>">Detail</a>
                                <form method="POST" action="" style="display:inline;margin-left:6px" onsubmit="return confirm('Hapus pesanan #<?= (int)$p['id_pemesanan'] ?>? Kuota tiket akan dikembalikan.')">
                                    <input type="hidden" name="hapus_id" value="<?= (int)$p['id_pemesanan'] ?>">
                                    <button class="btn btn-sm btn-abu" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['id'])): ?>
            <h3 style="margin-top:28px;margin-bottom:12px">Rincian Pesanan #<?= (int)$_GET['id'] ?></h3>
            <?php if ($detail): ?>
                <div class="table-wrap">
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
                </div>
            <?php endif; ?>

            <?php
            $bayar = db_one("SELECT * FROM pembayaran WHERE id_pemesanan = ?", [$_GET['id']]);
            if ($bayar): ?>
                <form class="form-card" method="POST" action="" style="margin-top:20px">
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
