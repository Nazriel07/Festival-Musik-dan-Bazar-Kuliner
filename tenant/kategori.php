<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('tenant', $BASE);

$id_tenant = (int)($_SESSION['id_tenant'] ?? 0);
$kategori = db_all(
    "SELECT * FROM kategori_kuliner WHERE id_tenant = ? ORDER BY id_kategori DESC",
    [$id_tenant]
);

$notif = '';

if (isset($_GET['hapus'])) {
    $id_kat = (int)$_GET['hapus'];
    $dipakai = db_one(
        "SELECT COUNT(*) AS n FROM produk WHERE id_kategori = ? AND id_tenant = ?",
        [$id_kat, $id_tenant]
    );
    if ($dipakai && (int)$dipakai['n'] > 0) {
        set_flash('Kategori tidak bisa dihapus karena masih dipakai ' . (int)$dipakai['n'] . ' produk.', 'error');
    } else {
        db_exec(
            "DELETE FROM kategori_kuliner WHERE id_kategori = ? AND id_tenant = ?",
            [$id_kat, $id_tenant]
        );
        reset_auto_increment_if_empty('kategori_kuliner');
        set_flash('Kategori berhasil dihapus.', 'success');
    }
    redirect('kategori.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_one(
        "SELECT * FROM kategori_kuliner WHERE id_kategori = ? AND id_tenant = ?",
        [$_GET['edit'], $id_tenant]
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_kategori'] ?? '');
    if ($nama === '') {
        $notif = 'Nama kategori wajib diisi.';
    } elseif (!empty($_POST['id_kategori'])) {
        db_exec(
            "UPDATE kategori_kuliner SET nama_kategori = ? WHERE id_kategori = ? AND id_tenant = ?",
            [$nama, $_POST['id_kategori'], $id_tenant]
        );
        set_flash('Kategori berhasil diperbarui.', 'success');
        redirect('kategori.php');
    } else {
        db_exec(
            "INSERT INTO kategori_kuliner (id_tenant, nama_kategori) VALUES (?, ?)",
            [$id_tenant, $nama]
        );
        set_flash('Kategori berhasil ditambahkan.', 'success');
        redirect('kategori.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Saya</title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=50">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Kategori Kuliner Milik <?= e($_SESSION['nama_tenant'] ?? '') ?></h2>
        <p>Kategori yang kamu buat hanya bisa dipakai oleh tenant kamu sendiri.</p>

        <?php if ($notif): ?>
            <div class="flash flash-error"><?= e($notif) ?></div>
        <?php endif; ?>

        <h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
        <form class="form-card" method="POST" action="">
            <?php if ($edit): ?>
                <input type="hidden" name="id_kategori" value="<?= e($edit['id_kategori']) ?>">
            <?php endif; ?>

            <label for="nama_kategori">Nama Kategori</label>
            <input id="nama_kategori" name="nama_kategori" required
                   placeholder="contoh: Minuman"
                   value="<?= e($edit['nama_kategori'] ?? '') ?>">

            <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-abu btn-sm" href="kategori.php">Batal</a>
            <?php endif; ?>
        </form>

        <h3>Daftar Kategori</h3>
        <?php if (!$kategori): ?>
            <div class="kosong">Belum ada kategori. Tambahkan kategori pertama kamu di atas.</div>
        <?php else: ?>
            <table>
                <thead><tr><th>ID</th><th>Nama Kategori</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($kategori as $k): ?>
                        <tr>
                            <td>#<?= (int)$k['id_kategori'] ?></td>
                            <td><?= e($k['nama_kategori']) ?></td>
                            <td>
                                <a class="btn btn-sm" href="?edit=<?= (int)$k['id_kategori'] ?>">Edit</a>
                                <a class="btn btn-sm btn-pink" href="?hapus=<?= (int)$k['id_kategori'] ?>" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <p style="margin-top:20px"><a class="btn btn-sm" href="produk.php">← Kembali ke Produk Saya</a></p>
    </main>

    <?php include(__DIR__ . "/../layout/footer.html") ?>
</body>
</html>
