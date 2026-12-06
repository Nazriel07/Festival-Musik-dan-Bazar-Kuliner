<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('admin', $BASE);

// Daftar entitas yang boleh dikelola admin (whitelist, aman untuk query)
$config = [
    'artis' => [
        'judul' => 'Artis',
        'tabel' => 'artis',
        'pk'    => 'id_artis',
        'kolom' => [
            'nama_artis' => ['label' => 'Nama Artis', 'tipe' => 'text'],
            'genre'      => ['label' => 'Genre', 'tipe' => 'text'],
            'asal'       => ['label' => 'Asal', 'tipe' => 'text'],
        ],
    ],
    'panggung' => [
        'judul' => 'Panggung',
        'tabel' => 'panggung',
        'pk'    => 'id_panggung',
        'kolom' => [
            'nama_panggung' => ['label' => 'Nama Panggung', 'tipe' => 'text'],
            'lokasi'        => ['label' => 'Lokasi', 'tipe' => 'text'],
        ],
    ],
    'jadwal' => [
        'judul' => 'Jadwal Acara',
        'tabel' => 'jadwal_acara',
        'pk'    => 'id_jadwal',
        'kolom' => [
            'id_artis'    => ['label' => 'Artis', 'tipe' => 'select', 'opsi' => "SELECT id_artis AS id, nama_artis AS label FROM artis ORDER BY nama_artis"],
            'id_panggung' => ['label' => 'Panggung', 'tipe' => 'select', 'opsi' => "SELECT id_panggung AS id, nama_panggung AS label FROM panggung ORDER BY nama_panggung"],
            'tanggal'     => ['label' => 'Tanggal', 'tipe' => 'date'],
            'jam_mulai'   => ['label' => 'Jam Mulai', 'tipe' => 'time'],
            'jam_selesai' => ['label' => 'Jam Selesai', 'tipe' => 'time'],
        ],
    ],
    'tiket' => [
        'judul' => 'Tiket',
        'tabel' => 'tiket',
        'pk'    => 'id_tiket',
        'kolom' => [
            'nama_tiket' => ['label' => 'Nama Tiket', 'tipe' => 'text'],
            'harga'      => ['label' => 'Harga', 'tipe' => 'number', 'step' => '0.01'],
            'kuota'      => ['label' => 'Kuota', 'tipe' => 'number'],
        ],
    ],
    // Catatan: kategori kuliner sekarang dikelola tenant (tenant/kategori.php),
    // bukan lagi oleh admin.
];

$entity = $_GET['e'] ?? 'artis';
if (!isset($config[$entity])) {
    $entity = 'artis';
}
$c = $config[$entity];

function tampil_nilai(array $meta, $nilai): string
{
    if (($meta['tipe'] ?? 'text') !== 'select') {
        return e($nilai);
    }
    foreach (db_all($meta['opsi']) as $o) {
        if ((string)$o['id'] === (string)$nilai) {
            return e($o['label']);
        }
    }
    return e($nilai);
}

if (isset($_GET['hapus'])) {
    db_exec("DELETE FROM {$c['tabel']} WHERE {$c['pk']} = ?", [$_GET['hapus']]);
    reset_auto_increment_if_empty($c['tabel']);
    set_flash("Data {$c['judul']} berhasil dihapus.", 'success');
    redirect('master.php?e=' . $entity);
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_one("SELECT * FROM {$c['tabel']} WHERE {$c['pk']} = ?", [$_GET['edit']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($c['kolom'] as $kolom => $meta) {
        $data[$kolom] = $_POST[$kolom] ?? '';
    }

    if (!empty($_POST['id'])) {
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
        $params = array_values($data);
        $params[] = $_POST['id'];
        db_exec("UPDATE {$c['tabel']} SET $set WHERE {$c['pk']} = ?", $params);
        set_flash("Data {$c['judul']} berhasil diperbarui.", 'success');
    } else {
        $kolom_list = implode(', ', array_keys($data));
        $tanda = implode(', ', array_fill(0, count($data), '?'));
        db_exec("INSERT INTO {$c['tabel']} ($kolom_list) VALUES ($tanda)", array_values($data));
        set_flash("Data {$c['judul']} berhasil ditambahkan.", 'success');
    }
    redirect('master.php?e=' . $entity);
}

$rows = db_all("SELECT * FROM {$c['tabel']} ORDER BY {$c['pk']} DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Master - <?= e($c['judul']) ?></title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=31">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Data Master</h2>
        <div class="tabs">
            <?php foreach ($config as $key => $item): ?>
                <a class="<?= $key === $entity ? 'aktif' : '' ?>" href="?e=<?= e($key) ?>"><?= e($item['judul']) ?></a>
            <?php endforeach; ?>
        </div>

        <h3><?= $edit ? 'Edit' : 'Tambah' ?> <?= e($c['judul']) ?></h3>
        <form class="form-card" method="POST" action="">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= e($edit[$c['pk']]) ?>">
            <?php endif; ?>

            <?php foreach ($c['kolom'] as $kolom => $meta): ?>
                <label for="<?= e($kolom) ?>"><?= e($meta['label']) ?></label>
                <?php if (($meta['tipe'] ?? 'text') === 'select'): ?>
                    <select id="<?= e($kolom) ?>" name="<?= e($kolom) ?>" required>
                        <option value="">-- pilih --</option>
                        <?php foreach (db_all($meta['opsi']) as $o): ?>
                            <option value="<?= e($o['id']) ?>"
                                <?= ($edit && (string)$edit[$kolom] === (string)$o['id']) ? 'selected' : '' ?>>
                                <?= e($o['label']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="<?= e($kolom) ?>" name="<?= e($kolom) ?>"
                           type="<?= e($meta['tipe']) ?>"
                           <?= isset($meta['step']) ? 'step="' . e($meta['step']) . '"' : '' ?>
                           required
                           value="<?= e($edit[$kolom] ?? '') ?>">
                <?php endif; ?>
            <?php endforeach; ?>

            <button class="btn" type="submit"><?= $edit ? 'Simpan Perubahan' : 'Tambah Data' ?></button>
            <?php if ($edit): ?>
                <a class="btn btn-abu btn-sm" href="?e=<?= e($entity) ?>">Batal</a>
            <?php endif; ?>
        </form>

        <h3>Daftar <?= e($c['judul']) ?></h3>
        <?php if (!$rows): ?>
            <p>Belum ada data.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <?php foreach ($c['kolom'] as $meta): ?>
                            <th><?= e($meta['label']) ?></th>
                        <?php endforeach; ?>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <?php foreach ($c['kolom'] as $kolom => $meta): ?>
                                <td><?= tampil_nilai($meta, $r[$kolom]) ?></td>
                            <?php endforeach; ?>
                            <td>
                                <a class="btn btn-sm" href="?e=<?= e($entity) ?>&edit=<?= e($r[$c['pk']]) ?>">Edit</a>
                                <a class="btn btn-sm btn-pink" href="?e=<?= e($entity) ?>&hapus=<?= e($r[$c['pk']]) ?>" onclick="return confirm('Hapus data ini?')">Hapus</a>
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
