<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$id = (int)($_GET['id'] ?? 0);
$tiket = db_one("SELECT * FROM tiket WHERE id_tiket = ?", [$id]);
if (!$tiket) {
    set_flash('Tiket tidak ditemukan.', 'error');
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $metode = trim($_POST['metode'] ?? 'transfer');

    if ($nama === '' || $email === '' || $jumlah < 1) {
        $error = 'Nama, email, dan jumlah wajib diisi dengan benar.';
    } elseif ($jumlah > (int)$tiket['kuota']) {
        $error = 'Kuota tidak cukup. Sisa kuota: ' . (int)$tiket['kuota'];
    } else {
        mysqli_begin_transaction($DB);
        try {
            $id_pengunjung = db_exec(
                "INSERT INTO pengunjung (nama, email, no_hp) VALUES (?, ?, ?)",
                [$nama, $email, $no_hp]
            );

            $id_pemesanan = db_exec(
                "INSERT INTO pemesanan (tanggal_pemesanan, id_pengunjung) VALUES (NOW(), ?)",
                [$id_pengunjung]
            );

            db_exec(
                "INSERT INTO detail_pemesanan (id_pemesanan, id_tiket, jumlah, harga_pesan) VALUES (?, ?, ?, ?)",
                [$id_pemesanan, $id, $jumlah, $tiket['harga']]
            );

            db_exec(
                "UPDATE tiket SET kuota = kuota - ? WHERE id_tiket = ?",
                [$jumlah, $id]
            );

            db_exec(
                "INSERT INTO pembayaran (id_pemesanan, tanggal_bayar, metode, status) VALUES (?, NOW(), ?, 'belum')",
                [$id_pemesanan, $metode]
            );

            mysqli_commit($DB);
            set_flash("Pemesanan berhasil! Kode pesanan: #{$id_pemesanan}. Silakan cek pesanan dan lakukan pembayaran.", 'success');
            redirect('cek_pesanan.php');
        } catch (Throwable $err) {
            mysqli_rollback($DB);
            $error = 'Pemesanan gagal: ' . $err->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beli Tiket</title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Beli Tiket: <?= e($tiket['nama_tiket']) ?></h2>
        <p>Harga: <b class="harga">Rp <?= number_format((float)$tiket['harga'], 0, ',', '.') ?></b> &nbsp; | &nbsp; Sisa kuota: <b><?= (int)$tiket['kuota'] ?></b></p>

        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form-card" method="POST" action="">
            <label for="nama">Nama</label>
            <input id="nama" name="nama" required value="<?= e($_POST['nama'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">

            <label for="no_hp">No. HP (opsional)</label>
            <input id="no_hp" name="no_hp" value="<?= e($_POST['no_hp'] ?? '') ?>">

            <label for="jumlah">Jumlah Tiket</label>
            <input id="jumlah" name="jumlah" type="number" min="1" max="<?= (int)$tiket['kuota'] ?>" value="1" required>

            <label for="metode">Metode Pembayaran</label>
            <select id="metode" name="metode">
                <option value="transfer">Transfer</option>
                <option value="tunai">Tunai</option>
                <option value="qris">QRIS</option>
            </select>

            <button class="btn" type="submit">Bayar Sekarang</button>
            <a class="btn btn-abu btn-sm" href="index.php">Batal</a>
        </form>
    </main>

</body>
</html>
