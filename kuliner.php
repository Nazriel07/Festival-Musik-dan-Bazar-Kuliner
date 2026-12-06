<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$rupiah = fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
$q = trim($_GET['q'] ?? '');

/* ---------- Data produk ---------- */
$sql = "
    SELECT pr.*, t.nama_tenant, k.nama_kategori
    FROM produk pr
    JOIN tenant t ON t.id_tenant = pr.id_tenant
    JOIN kategori_kuliner k ON k.id_kategori = pr.id_kategori
";
$params = [];
if ($q !== '') {
    $sql .= " WHERE pr.nama_produk LIKE ? OR t.nama_tenant LIKE ? OR k.nama_kategori LIKE ?";
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= " ORDER BY k.nama_kategori, pr.nama_produk";
$produk = db_all($sql, $params);
$semuaProduk = db_all("
    SELECT pr.id_produk, pr.nama_produk, pr.harga, t.nama_tenant, k.nama_kategori
    FROM produk pr
    JOIN tenant t ON t.id_tenant = pr.id_tenant
    JOIN kategori_kuliner k ON k.id_kategori = pr.id_kategori
");
$byId = [];
foreach ($semuaProduk as $p) {
    $byId[(int)$p['id_produk']] = $p;
}

/* ---------- Aksi keranjang ---------- */
if (isset($_GET['topup'])) {
    set_flash('Top up saldo SoundBite Pay segera tersedia di halaman ini.', 'info');
    redirect('kuliner.php');
}
if (isset($_GET['hapus_semua'])) {
    unset($_SESSION['keranjang']);
    set_flash('Keranjang kuliner dikosongkan.', 'info');
    redirect('kuliner.php#keranjang');
}
foreach (['tambah', 'kurang', 'hapus'] as $aksi) {
    if (!isset($_GET[$aksi])) continue;
    $pid = (int)$_GET[$aksi];
    if (!isset($byId[$pid])) {
        set_flash('Menu tidak ditemukan.', 'error');
        redirect('kuliner.php');
    }
    $keranjang = $_SESSION['keranjang'] ?? [];
    if ($aksi === 'tambah') {
        $keranjang[$pid] = min(20, (int)($keranjang[$pid] ?? 0) + 1);
    } elseif ($aksi === 'kurang') {
        $keranjang[$pid] = (int)($keranjang[$pid] ?? 0) - 1;
        if ($keranjang[$pid] < 1) unset($keranjang[$pid]);
    } else {
        unset($keranjang[$pid]);
    }
    $_SESSION['keranjang'] = $keranjang;
    redirect('kuliner.php#keranjang');
}

/* ---------- Isi keranjang ---------- */
$cartRows = [];
$subtotal = 0;
foreach (($_SESSION['keranjang'] ?? []) as $pid => $jumlah) {
    $pid = (int)$pid;
    $jumlah = (int)$jumlah;
    if (!isset($byId[$pid]) || $jumlah < 1) continue;
    $row = $byId[$pid];
    $row['jumlah'] = $jumlah;
    $row['subtotal'] = $jumlah * (float)$row['harga'];
    $cartRows[] = $row;
    $subtotal += $row['subtotal'];
}
$voucher = $subtotal >= 50000 ? 15000 : 0;
$totalBayar = max(0, $subtotal - $voucher);

/* ---------- Checkout pre-order ---------- */
$checkoutError = '';
if (isset($_POST['checkout'])) {
    $nama = trim($_POST['nama_pemesan'] ?? '');
    $email = trim($_POST['email_pemesan'] ?? '');
    $waktuAmbil = trim($_POST['waktu_ambil'] ?? 'Ambil Segera (~10 menit dari sekarang)');

    if (!db_one("SHOW TABLES LIKE 'pemesanan_kuliner'")) {
        $checkoutError = 'Tabel pre-order belum ada. Import dulu sql/kuliner.sql ke database beat_and_eat.';
    } elseif ($nama === '') {
        $checkoutError = 'Nama pemesan wajib diisi.';
    } elseif (!$cartRows) {
        $checkoutError = 'Keranjang masih kosong. Tambahkan menu terlebih dahulu.';
    } else {
        mysqli_begin_transaction($DB);
        try {
            $kode = 'KUL-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $idOrder = db_exec(
                "INSERT INTO pemesanan_kuliner (kode_pesanan, tanggal_pemesanan, nama_pemesan, email_pemesan, status, total) VALUES (?, NOW(), ?, ?, 'disiapkan', ?)",
                [$kode, $nama, $email, $totalBayar]
            );
            foreach ($cartRows as $row) {
                db_exec(
                    "INSERT INTO detail_pemesanan_kuliner (id_pemesanan_kuliner, id_produk, nama_produk, harga, jumlah) VALUES (?, ?, ?, ?, ?)",
                    [$idOrder, $row['id_produk'], $row['nama_produk'], $row['harga'], $row['jumlah']]
                );
            }
            mysqli_commit($DB);
            unset($_SESSION['keranjang']);
            set_flash('Pre-order berhasil! Kode pesanan ' . $kode . ' — ' . $waktuAmbil . '. Tunjukkan kode ini di booth.', 'success');
            redirect('kuliner.php#keranjang');
        } catch (Throwable $err) {
            mysqli_rollback($DB);
            $checkoutError = 'Pre-order gagal: ' . $err->getMessage();
        }
    }
}

/* ---------- Tampilan ---------- */
$kategori = [];
foreach ($produk as $p) {
    if (!in_array($p['nama_kategori'], $kategori, true)) $kategori[] = $p['nama_kategori'];
}
$thumbStyles = [
    ['thumb-orange', '🍢', 'HALAL'],
    ['thumb-teal', '☕', 'POPULER'],
    ['thumb-pink', '🍗', 'HALAL'],
    ['thumb-green', '🍜', 'HALAL'],
    ['thumb-gold', '🍰', 'SUNDA'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bazar Kuliner — BNEAT '26</title>
    <link rel="stylesheet" href="layout/style.css?v=31">
    <link rel="icon" type="image/png" href="layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <div class="checkout-grid">
            <!-- ===== DAFTAR MENU ===== -->
            <div>
                <span class="eyebrow"><span class="dot"></span> Zona Kuliner A, B, C &amp; D</span>
                <h2 style="margin-top:14px">Jelajahi Menu Bazar Kuliner</h2>
                <p class="section-sub">Pesan dari area konser, pantau estimasi masak, dan ambil di booth saat notifikasi siap muncul.</p>

                <?php if (is_login() && role() === 'tenant'): ?>
                    <div class="btn-row" style="margin-top:12px">
                        <a class="btn btn-sm btn-outline" href="tenant/kategori.php">Kelola Kategori</a>
                        <a class="btn btn-sm btn-outline" href="tenant/produk.php">Produk Saya</a>
                    </div>
                <?php endif; ?>

                <div class="filter-chips" id="filterChips">
                    <button class="chip active" type="button" data-filter="semua">Semua Menu (<?= count($semuaProduk) ?>)</button>
                    <?php foreach ($kategori as $kat): ?>
                        <button class="chip" type="button" data-filter="<?= e($kat) ?>"><?= e($kat) ?></button>
                    <?php endforeach; ?>
                    <a class="chip" href="index.php#kuliner" style="display:flex;align-items:center">&larr; Kembali ke Beranda</a>
                </div>

                <?php if (!$produk): ?>
                    <div class="kosong">
                        <?= $q !== '' ? 'Tidak ada menu yang cocok dengan pencarian "' . e($q) . '".' : 'Belum ada produk kuliner.' ?>
                    </div>
                <?php else: ?>
                    <div class="menu-grid" id="menuGrid">
                        <?php foreach ($produk as $i => $p): ?>
                            <?php $th = $thumbStyles[$i % count($thumbStyles)] ?>
                            <article class="menu-card" data-kategori="<?= e($p['nama_kategori']) ?>">
                                <div class="menu-thumb <?= e($th[0]) ?>">
                                    <span aria-hidden="true"><?= e($th[1]) ?></span>
                                    <small><?= e($th[2]) ?></small>
                                </div>
                                <div class="menu-info">
                                    <span class="menu-booth">Booth <?= e('A-' . str_pad((string)$p['id_produk'], 2, '0', STR_PAD_LEFT)) ?> &bull; <?= e($p['nama_tenant']) ?></span>
                                    <b class="menu-name"><?= e($p['nama_produk']) ?></b>
                                    <span class="menu-desc"><?= e($p['nama_kategori']) ?> &mdash; disiapkan tenant, ambil di booth tanpa antre.</span>
                                    <div class="menu-bottom">
                                        <b><?= e($rupiah($p['harga'])) ?></b>
                                        <a class="btn btn-sm btn-gold" href="kuliner.php?tambah=<?= (int)$p['id_produk'] ?>">+ Pesan</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ===== KERANJANG ===== -->
            <aside class="summary-card" id="keranjang">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
                    <h3 class="section-title-sm" style="margin:0"><span class="summary-icon">🛒</span> Keranjang Kuliner</h3>
                    <?php if ($cartRows): ?><a class="small muted" href="kuliner.php?hapus_semua=1">Hapus Semua</a><?php endif; ?>
                </div>
                <p class="small muted" style="margin:5px 0 0">Pre-Order &amp; Ambil di Booth Tanpa Antre</p>

                <?php if ($checkoutError): ?>
                    <div class="flash flash-error"><?= e($checkoutError) ?></div>
                <?php endif; ?>

                <div class="summary-block">
                    <label for="waktu_ambil">Waktu Pengambilan di Booth</label>
                    <select id="waktu_ambil" name="waktu_ambil" form="checkoutForm" class="pickup-box">
                        <option>Ambil Segera (~10 menit dari sekarang)</option>
                        <option>Ambil Setelah Main Stage (21:00 WIB)</option>
                        <option>Ambil Saat Notifikasi Siap</option>
                    </select>
                </div>

                <div class="summary-block">
                    <?php if (!$cartRows): ?>
                        <div class="empty-cart">Keranjang masih kosong.<br>Klik <b>+ Pesan</b> pada menu favoritmu.</div>
                    <?php else: ?>
                        <?php foreach ($cartRows as $row): ?>
                            <div class="cart-item">
                                <div style="min-width:0">
                                    <span class="menu-booth">Booth <?= e('A-' . str_pad((string)$row['id_produk'], 2, '0', STR_PAD_LEFT)) ?></span>
                                    <b><?= e($row['nama_produk']) ?></b>
                                    <small><?= e($rupiah($row['harga'])) ?></small>
                                </div>
                                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex:0 0 auto">
                                    <div class="qty-control">
                                        <a class="qty-btn" href="kuliner.php?kurang=<?= (int)$row['id_produk'] ?>" aria-label="Kurangi">&minus;</a>
                                        <b style="min-width:22px;text-align:center;font-size:.85rem"><?= (int)$row['jumlah'] ?></b>
                                        <a class="qty-btn" href="kuliner.php?tambah=<?= (int)$row['id_produk'] ?>" aria-label="Tambah">+</a>
                                    </div>
                                    <a class="small muted" href="kuliner.php?hapus=<?= (int)$row['id_produk'] ?>">Hapus</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form id="checkoutForm" method="POST" action="kuliner.php#keranjang">
                    <div class="summary-block">
                        <label for="nama_pemesan">Nama Pemesan</label>
                        <input id="nama_pemesan" name="nama_pemesan" required placeholder="Raka Pratama" value="<?= e($_POST['nama_pemesan'] ?? '') ?>">
                        <label for="email_pemesan">Email / WhatsApp (opsional)</label>
                        <input id="email_pemesan" name="email_pemesan" placeholder="raka@email.com" value="<?= e($_POST['email_pemesan'] ?? '') ?>">
                    </div>

                    <div class="summary-block">
                        <div class="summary-line"><span>Total Menu (<?= count($cartRows) ?> item)</span><b><?= e($rupiah($subtotal)) ?></b></div>
                        <div class="summary-line voucher-line"><span>Voucher Kuliner 3-Day Pass</span><b>&minus; <?= e($rupiah($voucher)) ?></b></div>
                        <div class="summary-total"><span>Total Bayar</span><strong><?= e($rupiah($totalBayar)) ?></strong></div>
                        <button class="btn btn-lg btn-gold" type="submit" name="checkout" style="margin-top:18px" <?= $cartRows ? '' : 'disabled' ?>>Bayar dengan SoundBite Pay</button>
                    </div>
                </form>
            </aside>
        </div>

        <div class="note-strip" style="margin-top:26px">
            <div class="wallet-chip">
                <span class="wallet-icon">▣</span>
                <span><small>SoundBite Pay</small><b>Rp 325.000</b></span>
            </div>
            <a class="btn btn-sm btn-outline" href="kuliner.php?topup=1">+ Top Up</a>
            <span class="small muted">Pembayaran kuliner dipotong langsung dari saldo gelang NFC.</span>
        </div>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>

    <script>
        (function () {
            var chips = document.querySelectorAll('#filterChips .chip[data-filter]');
            var cards = document.querySelectorAll('#menuGrid .menu-card');
            chips.forEach(function (chip) {
                chip.addEventListener('click', function () {
                    chips.forEach(function (c) { c.classList.remove('active'); });
                    chip.classList.add('active');
                    var filter = chip.dataset.filter;
                    cards.forEach(function (card) {
                        card.style.display = (filter === 'semua' || card.dataset.kategori === filter) ? '' : 'none';
                    });
                });
            });
        })();
    </script>
</body>
</html>
