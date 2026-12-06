<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$email = trim($_GET['email'] ?? '');
$pesanan = null;
$items = [];
$daftar = [];

if ($email !== '') {
    $daftar = db_all("
        SELECT p.id_pemesanan, p.tanggal_pemesanan, peng.nama,
               (SELECT b.status FROM pembayaran b
                WHERE b.id_pemesanan = p.id_pemesanan
                ORDER BY b.id_pembayaran DESC LIMIT 1) AS status
        FROM pemesanan p
        JOIN pengunjung peng ON peng.id_pengunjung = p.id_pengunjung
        WHERE peng.email = ?
        ORDER BY p.id_pemesanan DESC
    ", [$email]);

    if ($daftar) {
        $ids = array_map('intval', array_column($daftar, 'id_pemesanan'));
        $pilih = (int)($_GET['pilih'] ?? 0);

        if (in_array($pilih, $ids, true)) {
            $pesanan = db_one("
                SELECT p.*, peng.nama, peng.email, peng.no_hp,
                       b.id_pembayaran, b.metode, b.status, b.tanggal_bayar
                FROM pemesanan p
                JOIN pengunjung peng ON peng.id_pengunjung = p.id_pengunjung
                LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
                WHERE p.id_pemesanan = ? AND peng.email = ?
            ", [$pilih, $email]);

            if ($pesanan) {
                $items = db_all("
                    SELECT d.jumlah, d.harga_pesan, t.nama_tiket
                    FROM detail_pemesanan d
                    JOIN tiket t ON t.id_tiket = d.id_tiket
                    WHERE d.id_pemesanan = ?
                ", [$pilih]);
            }
        }
    }
}

$rupiah = fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Pesanan — BNEAT</title>
    <link rel="stylesheet" href="layout/style.css?v=44">
    <link rel="icon" type="image/png" href="layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <section style="margin-bottom:20px">
            <span class="eyebrow"><span class="dot"></span> E-Ticket &amp; Wallet</span>
            <h2 style="margin-top:14px">Cek Status Pesanan</h2>
            <p class="section-sub">Masukkan email yang dipakai saat membeli tiket untuk melihat status dan rincian pesanan.</p>
        </section>

        <form class="form-card" method="GET" action="cek_pesanan.php">
            <label for="email">Email Pemesan</label>
            <input id="email" name="email" type="email" required value="<?= e($email) ?>" placeholder="Email yang dipakai saat membeli tiket">
            <button class="btn" type="submit" style="margin-top:10px">Cek Pesanan &rarr;</button>
        </form>

        <?php if ($email !== ''): ?>
            <h3 style="margin-top:26px">Pesanan untuk <?= e($email) ?></h3>
            <?php if (!$daftar): ?>
                <div class="flash flash-error">Tidak ada pesanan yang terdaftar dengan email ini.</div>
            <?php else: ?>
                <div class="table-wrap" style="margin-top:14px">
                    <table>
                        <thead><tr><th>Kode Pesanan</th><th>Nama Pemesan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($daftar as $d): ?>
                                <?php $st = $d['status'] ?: 'belum'; ?>
                                <tr>
                                    <td><b>#<?= (int)$d['id_pemesanan'] ?></b></td>
                                    <td><?= e($d['nama']) ?></td>
                                    <td><?= e($d['tanggal_pemesanan']) ?></td>
                                    <td><span class="badge badge-<?= e($st) ?>"><?= e(strtoupper($st)) ?></span></td>
                                    <td><a class="btn btn-sm" href="?email=<?= e(rawurlencode($email)) ?>&pilih=<?= (int)$d['id_pemesanan'] ?>">Lihat detail &rarr;</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($pesanan): ?>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:26px">
                    <h2>Pesanan #<?= (int)$pesanan['id_pemesanan'] ?></h2>
                    <?php $st = $pesanan['status'] ?? 'belum'; ?>
                    <span class="badge badge-<?= e($st) ?>"><?= e(strtoupper($st)) ?></span>
                </div>

                <div class="grid" style="margin-top:14px">
                    <div class="card">
                        <span class="small muted">Nama Pemegang</span>
                        <b style="display:block;margin-top:3px"><?= e($pesanan['nama']) ?></b>
                    </div>
                    <div class="card">
                        <span class="small muted">Email</span>
                        <b style="display:block;margin-top:3px"><?= e($pesanan['email']) ?></b>
                    </div>
                    <div class="card">
                        <span class="small muted">Tanggal Pesan</span>
                        <b style="display:block;margin-top:3px"><?= e($pesanan['tanggal_pemesanan']) ?></b>
                    </div>
                    <div class="card">
                        <span class="small muted">Metode Pembayaran</span>
                        <b style="display:block;margin-top:3px"><?= e($pesanan['metode'] ?? '-') ?></b>
                    </div>
                </div>

                <h3 style="margin-top:28px">Rincian Tiket</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Tiket</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            <?php $total = 0; foreach ($items as $it): $sub = (int)$it['jumlah'] * (float)$it['harga_pesan']; $total += $sub; ?>
                                <tr>
                                    <td><b><?= e($it['nama_tiket']) ?></b></td>
                                    <td><?= (int)$it['jumlah'] ?></td>
                                    <td><?= e($rupiah($it['harga_pesan'])) ?></td>
                                    <td><?= e($rupiah($sub)) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="3">Total Pembayaran</th><th><?= e($rupiah($total)) ?></th></tr></tfoot>
                    </table>
                </div>
                <p class="small muted" style="margin-top:14px">Status pembayaran diperbarui oleh admin setelah konfirmasi. Simpan kode pesanan ini untuk penukaran gelang NFC.</p>
        <?php endif; ?>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>
</body>
</html>
