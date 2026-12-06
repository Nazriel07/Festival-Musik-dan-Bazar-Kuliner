<?php
require_once __DIR__ . '/../service/helpers.php';
$BASE = '../';
require_role('tenant', $BASE);

$id_tenant = (int)($_SESSION['id_tenant'] ?? 0);
$rupiah = fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');

$statusLabels = [
    'disiapkan' => 'Disiapkan',
    'siap'      => 'Siap Diambil',
    'selesai'   => 'Selesai',
];

$filter = $_GET['status'] ?? 'semua';
if (!in_array($filter, ['semua', 'disiapkan', 'siap', 'selesai'], true)) {
    $filter = 'semua';
}

$tabelAda = (bool)db_one("SHOW TABLES LIKE 'pemesanan_kuliner'")
    && (bool)db_one("SHOW TABLES LIKE 'detail_pemesanan_kuliner'");
$detailStatusAda = $tabelAda
    && (bool)db_one("SHOW COLUMNS FROM detail_pemesanan_kuliner LIKE 'status'");

if ($tabelAda && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pemesanan_kuliner'])) {
    $idOrder = (int)$_POST['id_pemesanan_kuliner'];
    $statusBaru = $_POST['status'] ?? '';

    if ($idOrder <= 0 || !isset($statusLabels[$statusBaru])) {
        set_flash('Status pesanan tidak valid.', 'error');
    } else {
        $punyaTenant = db_one("
            SELECT pk.kode_pesanan
            FROM pemesanan_kuliner pk
            JOIN detail_pemesanan_kuliner d ON d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
            JOIN produk pr ON pr.id_produk = d.id_produk
            WHERE pk.id_pemesanan_kuliner = ? AND pr.id_tenant = ?
            LIMIT 1
        ", [$idOrder, $id_tenant]);

        if (!$punyaTenant) {
            set_flash('Pesanan tidak ditemukan untuk tenant ini.', 'error');
        } else {
            if ($detailStatusAda) {
                db_exec("
                    UPDATE detail_pemesanan_kuliner d
                    JOIN produk pr ON pr.id_produk = d.id_produk
                    SET d.status = ?
                    WHERE d.id_pemesanan_kuliner = ? AND pr.id_tenant = ?
                ", [$statusBaru, $idOrder, $id_tenant]);
                db_exec("
                    UPDATE pemesanan_kuliner pk
                    SET pk.status = CASE
                        WHEN NOT EXISTS (
                            SELECT 1 FROM detail_pemesanan_kuliner d
                            WHERE d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
                              AND d.status != 'selesai'
                        ) THEN 'selesai'
                        WHEN EXISTS (
                            SELECT 1 FROM detail_pemesanan_kuliner d
                            WHERE d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
                              AND d.status = 'disiapkan'
                        ) THEN 'disiapkan'
                        ELSE 'siap'
                    END
                    WHERE pk.id_pemesanan_kuliner = ?
                ", [$idOrder]);
            } else {
                db_exec(
                    "UPDATE pemesanan_kuliner SET status = ? WHERE id_pemesanan_kuliner = ?",
                    [$statusBaru, $idOrder]
                );
            }
            set_flash(
                'Status pesanan ' . $punyaTenant['kode_pesanan'] . ' diperbarui menjadi "' . $statusLabels[$statusBaru] . '".',
                'success'
            );
        }
    }

    $redirFilter = $_POST['filter'] ?? $filter;
    $suffix = ($redirFilter !== 'semua' && isset($statusLabels[$redirFilter]))
        ? '?status=' . rawurlencode($redirFilter)
        : '';
    redirect('pesanan.php' . $suffix);
}

$stats = [
    'total_order'     => 0,
    'perlu_disiapkan' => 0,
    'siap_diambil'    => 0,
    'total_omzet'     => 0,
];
$orders = [];
$itemsByOrder = [];

if ($tabelAda) {
    if ($detailStatusAda) {
        $statsRow = db_one("
            SELECT
                COUNT(DISTINCT pk.id_pemesanan_kuliner) AS total_order,
                COUNT(DISTINCT CASE WHEN d.status = 'disiapkan' THEN pk.id_pemesanan_kuliner END) AS perlu_disiapkan,
                COUNT(DISTINCT CASE WHEN d.status = 'siap' THEN pk.id_pemesanan_kuliner END) AS siap_diambil,
                COALESCE(SUM(d.harga * d.jumlah), 0) AS total_omzet
            FROM pemesanan_kuliner pk
            JOIN detail_pemesanan_kuliner d ON d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
            JOIN produk pr ON pr.id_produk = d.id_produk
            WHERE pr.id_tenant = ?
        ", [$id_tenant]);
    } else {
        $statsRow = db_one("
            SELECT
                COUNT(DISTINCT pk.id_pemesanan_kuliner) AS total_order,
                COUNT(DISTINCT CASE WHEN pk.status = 'disiapkan' THEN pk.id_pemesanan_kuliner END) AS perlu_disiapkan,
                COUNT(DISTINCT CASE WHEN pk.status = 'siap' THEN pk.id_pemesanan_kuliner END) AS siap_diambil,
                COALESCE(SUM(d.harga * d.jumlah), 0) AS total_omzet
            FROM pemesanan_kuliner pk
            JOIN detail_pemesanan_kuliner d ON d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
            JOIN produk pr ON pr.id_produk = d.id_produk
            WHERE pr.id_tenant = ?
        ", [$id_tenant]);
    }
    if ($statsRow) {
        $stats = $statsRow;
    }

    $params = [$id_tenant];

    $orders = db_all("
        SELECT pk.id_pemesanan_kuliner, pk.kode_pesanan, pk.tanggal_pemesanan,
               pk.nama_pemesan, pk.email_pemesan, pk.status,
               SUM(d.jumlah) AS total_item,
               SUM(d.harga * d.jumlah) AS subtotal_tenant
        FROM pemesanan_kuliner pk
        JOIN detail_pemesanan_kuliner d ON d.id_pemesanan_kuliner = pk.id_pemesanan_kuliner
        JOIN produk pr ON pr.id_produk = d.id_produk
        WHERE pr.id_tenant = ?
        GROUP BY pk.id_pemesanan_kuliner, pk.kode_pesanan, pk.tanggal_pemesanan,
                 pk.nama_pemesan, pk.email_pemesan, pk.status
        ORDER BY FIELD(pk.status, 'disiapkan', 'siap', 'selesai'), pk.id_pemesanan_kuliner DESC
    ", $params);

    if ($orders) {
        $detailSql = "
            SELECT d.id_pemesanan_kuliner, d.nama_produk, d.harga, d.jumlah
            FROM detail_pemesanan_kuliner d
            JOIN produk pr ON pr.id_produk = d.id_produk
            WHERE pr.id_tenant = ?
            ORDER BY d.id_detail ASC
        ";
        if ($detailStatusAda) {
            $detailSql = "
                SELECT d.id_pemesanan_kuliner, d.nama_produk, d.harga, d.jumlah, d.status
                FROM detail_pemesanan_kuliner d
                JOIN produk pr ON pr.id_produk = d.id_produk
                WHERE pr.id_tenant = ?
                ORDER BY d.id_detail ASC
            ";
        }
        $detailRows = db_all($detailSql, [$id_tenant]);
        foreach ($detailRows as $dr) {
            $itemsByOrder[(int)$dr['id_pemesanan_kuliner']][] = $dr;
        }

        $filteredOrders = [];
        foreach ($orders as $o) {
            $oid = (int)$o['id_pemesanan_kuliner'];
            $tenantStatus = $o['status'] ?: 'disiapkan';

            if ($detailStatusAda) {
                $statuses = array_map(
                    fn($item) => $item['status'] ?: 'disiapkan',
                    $itemsByOrder[$oid] ?? []
                );
                if ($statuses && count(array_unique($statuses)) === 1) {
                    $tenantStatus = $statuses[0];
                } elseif (in_array('disiapkan', $statuses, true)) {
                    $tenantStatus = 'disiapkan';
                } elseif (in_array('siap', $statuses, true)) {
                    $tenantStatus = 'siap';
                } else {
                    $tenantStatus = 'selesai';
                }
            }

            $o['tenant_status'] = $tenantStatus;
            if ($filter === 'semua' || $tenantStatus === $filter) {
                $filteredOrders[] = $o;
            }
        }
        $orders = $filteredOrders;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Masuk — <?= e($_SESSION['nama_tenant'] ?? 'Tenant') ?></title>
    <link rel="stylesheet" href="<?= e($BASE) ?>layout/style.css?v=44">
    <link rel="icon" type="image/png" href="<?= e($BASE) ?>layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/../layout/header.html") ?>

    <main class="wrap form-page">
        <section style="display:flex;align-items:flex-end;justify-content:space-between;gap:14px;flex-wrap:wrap">
            <div>
                <span class="eyebrow"><span class="dot"></span> Booth Tenant &bull; Pre-Order Kuliner</span>
                <h2 style="margin-top:14px">Pesanan Masuk: <?= e($_SESSION['nama_tenant'] ?? '') ?></h2>
                <p class="section-sub">Pantau pesanan kuliner dari pengunjung dan ubah status saat makanan siap diambil di booth.</p>
            </div>
            <div class="btn-row" style="margin-top:0">
                <a class="btn btn-sm btn-outline" href="pesanan.php<?= $filter !== 'semua' ? '?status=' . e(rawurlencode($filter)) : '' ?>">↻ Muat Ulang</a>
                <a class="btn btn-sm" href="produk.php">Produk Saya</a>
                <a class="btn btn-sm btn-abu" href="kategori.php">Kategori Saya</a>
            </div>
        </section>

        <?php if (!$tabelAda): ?>
            <div class="flash flash-error" style="margin-top:18px">
                Tabel pre-order kuliner belum tersedia. Import dulu <code>sql/kuliner.sql</code> ke database <code>beat_and_eat</code>.
            </div>
        <?php else: ?>
            <div class="grid" style="margin-top:20px">
                <div class="card">
                    <span class="small muted">Total Pesanan</span>
                    <b style="display:block;font-size:1.35rem;margin-top:4px"><?= (int)$stats['total_order'] ?></b>
                </div>
                <div class="card">
                    <span class="small muted">Perlu Disiapkan</span>
                    <b style="display:block;font-size:1.35rem;margin-top:4px;color:var(--gold)"><?= (int)$stats['perlu_disiapkan'] ?></b>
                </div>
                <div class="card">
                    <span class="small muted">Siap Diambil</span>
                    <b style="display:block;font-size:1.35rem;margin-top:4px;color:var(--teal)"><?= (int)$stats['siap_diambil'] ?></b>
                </div>
                <div class="card">
                    <span class="small muted">Omzet Menu Tenant</span>
                    <b style="display:block;font-size:1.35rem;margin-top:4px;color:var(--green)"><?= e($rupiah($stats['total_omzet'])) ?></b>
                </div>
            </div>

            <div class="filter-chips" style="margin-top:20px">
                <a class="chip <?= $filter === 'semua' ? 'active' : '' ?>" href="pesanan.php">Semua (<?= (int)$stats['total_order'] ?>)</a>
                <a class="chip <?= $filter === 'disiapkan' ? 'active' : '' ?>" href="pesanan.php?status=disiapkan">Disiapkan (<?= (int)$stats['perlu_disiapkan'] ?>)</a>
                <a class="chip <?= $filter === 'siap' ? 'active' : '' ?>" href="pesanan.php?status=siap">Siap Diambil (<?= (int)$stats['siap_diambil'] ?>)</a>
                <a class="chip <?= $filter === 'selesai' ? 'active' : '' ?>" href="pesanan.php?status=selesai">Selesai</a>
            </div>

            <?php if (!$orders): ?>
                <div class="kosong" style="margin-top:16px">
                    <?= $filter === 'semua'
                        ? 'Belum ada pesanan kuliner yang masuk untuk menu tenant kamu.'
                        : 'Tidak ada pesanan dengan status "' . e($statusLabels[$filter] ?? $filter) . '".' ?>
                </div>
            <?php else: ?>
                <div class="table-wrap tenant-orders-table" style="margin-top:16px">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode &amp; Waktu</th>
                                <th>Pemesan</th>
                                <th>Menu Dipesan</th>
                                <th>Subtotal</th>
                                <th>Status</th>
                                <th>Ubah Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <?php
                                $oid = (int)$o['id_pemesanan_kuliner'];
                                $st = $o['tenant_status'] ?? ($o['status'] ?: 'disiapkan');
                                $stLabel = $statusLabels[$st] ?? ucfirst($st);
                                $items = $itemsByOrder[$oid] ?? [];
                                ?>
                                <tr>
                                    <td>
                                        <b><?= e($o['kode_pesanan']) ?></b><br>
                                        <small class="muted"><?= e($o['tanggal_pemesanan']) ?></small>
                                    </td>
                                    <td>
                                        <b><?= e($o['nama_pemesan']) ?></b>
                                        <?php if (!empty($o['email_pemesan'])): ?>
                                            <br><small class="muted"><?= e($o['email_pemesan']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php foreach ($items as $it): ?>
                                            <div>
                                                <b><?= (int)$it['jumlah'] ?>&times;</b> <?= e($it['nama_produk']) ?>
                                                <small class="muted">(<?= e($rupiah($it['harga'])) ?>)</small>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                    <td><b><?= e($rupiah($o['subtotal_tenant'])) ?></b></td>
                                    <td><span class="badge badge-<?= e($st) ?>"><?= e($stLabel) ?></span></td>
                                    <td>
                                        <form method="POST" action="" style="display:flex;gap:6px;align-items:center">
                                            <input type="hidden" name="id_pemesanan_kuliner" value="<?= $oid ?>">
                                            <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                            <select name="status" aria-label="Status pesanan <?= e($o['kode_pesanan']) ?>" style="margin:0;padding:6px 8px;min-width:125px;font-size:.8rem">
                                                <?php foreach ($statusLabels as $val => $lbl): ?>
                                                    <option value="<?= e($val) ?>" <?= $st === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-sm" type="submit">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <p style="margin-top:20px"><a class="btn btn-sm btn-abu" href="<?= e($BASE) ?>dashboard.php">&larr; Kembali ke Panel Tenant</a></p>
    </main>

    <?php include(__DIR__ . "/../layout/footer.html") ?>
</body>
</html>
