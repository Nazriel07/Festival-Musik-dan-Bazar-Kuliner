<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('admin', $BASE);

$fields = ['judul', 'subjudul', 'hari', 'jam', 'panggung', 'booth', 'rating', 'status_antrian', 'estimasi', 'popularitas'];

function hapus_foto_spotlight(?string $path): void
{
    if (!$path) return;
    $file = __DIR__ . '/../' . $path;
    if (is_file($file)) unlink($file);
}

// Isi form dari tiket paling laris (data terpopuler di database)
$prefill = [];
if (isset($_GET['populer'])) {
    $top = db_one("
        SELECT t.nama_tiket, SUM(d.jumlah) AS terjual
        FROM detail_pemesanan d
        JOIN tiket t ON t.id_tiket = d.id_tiket
        GROUP BY d.id_tiket
        ORDER BY terjual DESC, d.id_tiket ASC
        LIMIT 1
    ");
    if ($top) {
        $prefill = [
            'judul'         => $top['nama_tiket'],
            'subjudul'      => 'Tiket terlaris — ' . (int)$top['terjual'] . ' tiket terjual',
            'hari'          => 'Day 1',
            'jam'           => '21:00 WIB',
            'panggung'      => 'Sunset Main Stage',
            'booth'         => '-',
            'rating'        => '-',
            'status_antrian' => 'Pre-Order Buka',
            'estimasi'      => '-',
            'popularitas'   => (int)$top['terjual'],
        ];
        set_flash('Form diisi dari tiket terlaris: ' . $top['nama_tiket'] . '.', 'success');
    } else {
        set_flash('Belum ada data penjualan tiket.', 'error');
    }
    redirect('spotlight.php');
}

if (isset($_GET['hapus'])) {
    $row = db_one("SELECT foto FROM spotlight WHERE id_spotlight = ?", [$_GET['hapus']]);
    if ($row) hapus_foto_spotlight($row['foto']);
    db_exec("DELETE FROM spotlight WHERE id_spotlight = ?", [$_GET['hapus']]);
    set_flash('Spotlight dihapus.', 'success');
    redirect('spotlight.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_one("SELECT * FROM spotlight WHERE id_spotlight = ?", [$_GET['edit']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($fields as $f) {
        $data[$f] = $f === 'popularitas' ? (int)($_POST[$f] ?? 0) : trim($_POST[$f] ?? '');
    }
    if ($data['judul'] === '') {
        set_flash('Judul wajib diisi.', 'error');
        redirect('spotlight.php');
    }
    $data['aktif'] = isset($_POST['aktif']) ? 1 : 0;

    $fotoLama = $edit['foto'] ?? '';
    $fotoBaru = $fotoLama;
    if (!empty($_FILES['foto'])) {
        $err = (int)$_FILES['foto']['error'];
        if ($err !== UPLOAD_ERR_NO_FILE && $err !== UPLOAD_ERR_OK) {
            set_flash('Upload gagal (kode ' . $err . ').', 'error');
            redirect('spotlight.php' . ($edit ? '?edit=' . (int)$edit['id_spotlight'] : ''));
        }
        if ($err === UPLOAD_ERR_OK) {
            $info = @getimagesize($_FILES['foto']['tmp_name']);
            $mime = $info['mime'] ?? '';
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
            if (!isset($ext[$mime])) {
                set_flash('Format foto harus JPG/PNG/WebP/GIF.', 'error');
                redirect('spotlight.php' . ($edit ? '?edit=' . (int)$edit['id_spotlight'] : ''));
            }
            if ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                set_flash('Ukuran foto maksimal 2 MB.', 'error');
                redirect('spotlight.php' . ($edit ? '?edit=' . (int)$edit['id_spotlight'] : ''));
            }
            $nama = 'spotlight-' . date('ymd') . '-' . bin2hex(random_bytes(5)) . '.' . $ext[$mime];
            if (move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../assets/spotlight/' . $nama)) {
                if ($fotoLama) hapus_foto_spotlight($fotoLama);
                $fotoBaru = 'assets/spotlight/' . $nama;
            } else {
                set_flash('Gagal menyimpan foto. Periksa izin assets/spotlight.', 'error');
                redirect('spotlight.php' . ($edit ? '?edit=' . (int)$edit['id_spotlight'] : ''));
            }
        }
    }
    $data['foto'] = $fotoBaru;

    if (!empty($_POST['id'])) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $_POST['id'];
        db_exec("UPDATE spotlight SET $set WHERE id_spotlight = ?", $params);
        set_flash('Spotlight diperbarui.', 'success');
    } else {
        $cols = implode(', ', array_keys($data));
        $vals = implode(', ', array_fill(0, count($data), '?'));
        db_exec("INSERT INTO spotlight ($cols) VALUES ($vals)", array_values($data));
        set_flash('Spotlight ditambahkan.', 'success');
    }
    redirect('spotlight.php');
}

$rows = db_all("SELECT * FROM spotlight ORDER BY popularitas DESC, id_spotlight DESC");

$label = [
    'judul' => 'Judul', 'subjudul' => 'Subjudul', 'hari' => 'Hari', 'jam' => 'Jam',
    'panggung' => 'Panggung', 'booth' => 'Rekomendasi Booth', 'rating' => 'Rating',
    'status_antrian' => 'Status Antrean', 'estimasi' => 'Estimasi', 'popularitas' => 'Popularitas',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Spotlight — BNEAT</title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=41">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <div class="dash-heading">
            <div>
                <span class="eyebrow"><span class="dot"></span> Data Master</span>
                <h2>Kelola Spotlight</h2>
                <p class="section-sub">Kartu headliner di beranda. Yang ditampilkan adalah spotlight aktif dengan popularitas tertinggi.</p>
            </div>
        </div>

        <div class="btn-row" style="margin-bottom:16px">
            <a class="btn btn-sm" href="spotlight.php?populer=1">⚡ Isi dari tiket terlaris</a>
            <a class="btn btn-sm btn-abu" href="../index.php#acara">Lihat tampilan beranda</a>
        </div>

        <h3><?= $edit ? 'Edit' : 'Tambah' ?> Spotlight</h3>
        <form class="form-card" method="POST" action="" enctype="multipart/form-data">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int)$edit['id_spotlight'] ?>">
            <?php endif; ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
                <?php foreach ($fields as $f): ?>
                    <div>
                        <label for="<?= e($f) ?>"><?= e($label[$f]) ?></label>
                        <input id="<?= e($f) ?>" name="<?= e($f) ?>"
                               type="<?= $f === 'popularitas' ? 'number' : 'text' ?>"
                               <?= $f === 'popularitas' ? 'min="0"' : '' ?>
                               value="<?= e($prefill[$f] ?? $edit[$f] ?? '') ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <label for="foto">Foto Spotlight</label>
            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
            <span class="hint">JPG/PNG/WebP/GIF, maks 2 MB. Kosongkan untuk memakai foto lama.</span>
            <?php if ($edit && !empty($edit['foto'])): ?>
                <img class="field-preview" src="<?= e($BASE . $edit['foto']) ?>" alt="Foto saat ini">
            <?php endif; ?>

            <label style="display:flex;align-items:center;gap:9px;font-weight:500;margin-top:14px">
                <input type="checkbox" name="aktif" value="1" <?= (!$edit || !empty($edit['aktif'])) ? 'checked' : '' ?>>
                Tampilkan di beranda
            </label>

            <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Spotlight' ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-abu btn-sm" href="spotlight.php">Batal</a>
            <?php endif; ?>
        </form>

        <h3>Daftar Spotlight</h3>
        <?php if (!$rows): ?>
            <div class="kosong">Belum ada spotlight. Isi manual atau klik "Isi dari tiket terlaris".</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Judul</th><th>Hari / Jam</th><th>Popularitas</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($r['foto'])): ?>
                                        <img class="admin-thumb" src="<?= e($BASE . $r['foto']) ?>" alt="">
                                    <?php endif; ?>
                                    <b><?= e($r['judul']) ?></b>
                                </td>
                                <td><?= e(trim(($r['hari'] ?? '') . ' / ' . ($r['jam'] ?? ''), ' /')) ?></td>
                                <td><?= (int)$r['popularitas'] ?></td>
                                <td><?= !empty($r['aktif']) ? '<span class="badge badge-lunas">aktif</span>' : '<span class="badge badge-belum">nonaktif</span>' ?></td>
                                <td>
                                    <a class="btn btn-sm" href="?edit=<?= (int)$r['id_spotlight'] ?>">Edit</a>
                                    <a class="btn btn-sm btn-pink" href="?hapus=<?= (int)$r['id_spotlight'] ?>" onclick="return confirm('Hapus spotlight ini?')">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include(__DIR__ . "/../layout/footer.html") ?>
</body>
</html>
