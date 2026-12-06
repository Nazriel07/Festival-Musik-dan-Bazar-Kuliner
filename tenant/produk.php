<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('tenant', $BASE);

$id_tenant = (int)($_SESSION['id_tenant'] ?? 0);
$kategori = db_all("SELECT * FROM kategori_kuliner WHERE id_tenant = ? ORDER BY nama_kategori", [$id_tenant]);
$produk = db_all("
    SELECT pr.*, k.nama_kategori
    FROM produk pr
    JOIN kategori_kuliner k ON k.id_kategori = pr.id_kategori
    WHERE pr.id_tenant = ?
    ORDER BY pr.id_produk DESC
", [$id_tenant]);

$notif = '';
if (isset($_GET['hapus'])) {
    db_exec("DELETE FROM produk WHERE id_produk = ? AND id_tenant = ?", [$_GET['hapus'], $id_tenant]);
    reset_auto_increment_if_empty('produk');
    set_flash('Produk berhasil dihapus.', 'success');
    redirect('produk.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_one("SELECT * FROM produk WHERE id_produk = ? AND id_tenant = ?", [$_GET['edit'], $id_tenant]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_produk'] ?? '');
    $harga = (float)($_POST['harga'] ?? 0);
    $id_kat = (int)($_POST['id_kategori'] ?? 0);

    if ($nama === '' || $harga <= 0 || $id_kat === 0) {
        $notif = 'Nama, harga, dan kategori wajib diisi dengan benar.';
    } elseif (!empty($_POST['id_produk'])) {
        db_exec(
            "UPDATE produk SET nama_produk = ?, harga = ?, id_kategori = ? WHERE id_produk = ? AND id_tenant = ?",
            [$nama, $harga, $id_kat, $_POST['id_produk'], $id_tenant]
        );
        set_flash('Produk berhasil diperbarui.', 'success');
        redirect('produk.php');
    } else {
        db_exec(
            "INSERT INTO produk (id_tenant, id_kategori, nama_produk, harga) VALUES (?, ?, ?, ?)",
            [$id_tenant, $id_kat, $nama, $harga]
        );
        set_flash('Produk berhasil ditambahkan.', 'success');
        redirect('produk.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk Saya</title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=51">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Produk Tenant: <?= e($_SESSION['nama_tenant'] ?? '') ?>
            <a class="btn btn-sm" href="pesanan.php">Pesanan Masuk</a>
            <a class="btn btn-sm btn-outline" href="kategori.php">Kelola Kategori</a>
        </h2>
        <?php if (!$kategori): ?>
            <div class="flash flash-error">Belum ada kategori. Buat dulu kategori lewat tombol <b>Kelola Kategori</b> sebelum menambah produk.</div>
        <?php endif; ?>

        <?php if ($notif): ?>
            <div class="flash flash-error"><?= e($notif) ?></div>
        <?php endif; ?>

        <h3><?= $edit ? 'Edit Produk' : 'Tambah Produk' ?></h3>
        <form class="form-card" method="POST" action="">
            <?php if ($edit): ?>
                <input type="hidden" name="id_produk" value="<?= (int)$edit['id_produk'] ?>">
            <?php endif; ?>

            <label for="nama_produk">Nama Produk</label>
            <input id="nama_produk" name="nama_produk" required value="<?= e($edit['nama_produk'] ?? '') ?>">

            <label for="harga">Harga</label>
            <input id="harga" name="harga" type="number" min="1" step="0.01" required value="<?= e($edit['harga'] ?? '') ?>">

            <label for="id_kategori">Kategori</label>
            <select id="id_kategori" name="id_kategori" required>
                <option value="">-- pilih kategori --</option>
                <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int)$k['id_kategori'] ?>"
                        <?= ($edit && (int)$edit['id_kategori'] === (int)$k['id_kategori']) ? 'selected' : '' ?>>
                        <?= e($k['nama_kategori']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Produk' ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-abu btn-sm" href="produk.php">Batal</a>
            <?php endif; ?>
        </form>

        <h3>Daftar Produk</h3>
        <?php if (!$produk): ?>
            <p>Belum ada produk.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($produk as $p): ?>
                        <tr>
                            <td><?= e($p['nama_produk']) ?></td>
                            <td><?= e($p['nama_kategori']) ?></td>
                            <td>Rp <?= number_format((float)$p['harga'], 0, ',', '.') ?></td>
                            <td>
                                <a class="btn btn-sm" href="?edit=<?= (int)$p['id_produk'] ?>">Edit</a>
                                <a class="btn btn-sm btn-pink" href="?hapus=<?= (int)$p['id_produk'] ?>" onclick="return confirm('Hapus produk ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <?php include(__DIR__ . "/../layout/footer.html") ?>
</body>
</html>
