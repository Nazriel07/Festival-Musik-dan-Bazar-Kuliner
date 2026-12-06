<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$id = (int)($_GET['id'] ?? 0);
$tiket = db_one("SELECT * FROM tiket WHERE id_tiket = ?", [$id]);
if (!$tiket) {
    set_flash('Tiket tidak ditemukan.', 'error');
    redirect('index.php');
}

$semuaTiket = db_all("SELECT * FROM tiket ORDER BY id_tiket");
$planTags = ['REGULAR ENTRY', 'FULL EXPERIENCE', 'ULTIMATE COMFORT'];
$rupiah = fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
$hargaSatuan = (float)$tiket['harga'];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $metode = trim($_POST['metode'] ?? 'transfer');

    if ($nama === '' || $email === '' || $no_hp === '' || $jumlah < 1) {
        $error = 'Nama, email, nomor WhatsApp, dan jumlah wajib diisi dengan benar.';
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
    <title>Beli Tiket — BNEAT</title>
    <link rel="stylesheet" href="layout/style.css?v=51">
    <link rel="icon" type="image/png" href="layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <section style="margin-bottom:22px">
            <span class="eyebrow"><span class="dot"></span> Bandung &bull; 18&ndash;20 Desember 2026</span>
            <h2 style="margin-top:14px">Pilih Tiket &amp; Festival Pass</h2>
            <p class="section-sub">Setiap tiket otomatis terhubung dengan Gelang NFC Cashless dan mencakup akses masuk ke booth bazar kuliner.</p>
        </section>

        <?php if ($error): ?>
            <div class="flash flash-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" id="hargaSatuan" value="<?= e($hargaSatuan) ?>">
            <div class="checkout-grid">

                <div class="checkout-main">
                    <div class="pick-bar">
                        <span class="pick-icon ticket-art-icon" aria-hidden="true"><img src="assets/ticket-icon-crop.png?v=1" alt=""></span>
                        <div style="flex:1;min-width:180px">
                            <b style="font-size:.83rem">Pilih Jenis Tiket</b>
                            <div class="small muted">3 hari tersedia &mdash; kuota terbatas</div>
                        </div>
                    </div>

                    <div class="option-grid">
                        <?php foreach ($semuaTiket as $i => $t): ?>
                            <a class="ticket-option <?= (int)$t['id_tiket'] === $id ? 'active' : '' ?>"
                               href="beli.php?id=<?= (int)$t['id_tiket'] ?>">
                                <span class="plan-tag <?= $i === 1 ? 'pink' : ($i === 2 ? 'gold' : '') ?>"><?= e($planTags[$i % 3]) ?></span>
                                <span class="ticket-name"><?= e($t['nama_tiket']) ?></span>
                                <span class="harga"><?= e($rupiah($t['harga'])) ?></span>
                                <span class="small muted" style="display:block;margin-top:5px">Sisa <?= (int)$t['kuota'] ?> tiket</span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="card" style="margin-top:4px">
                        <h3>Metode Pembayaran</h3>
                        <p class="small muted">Pilih cara pembayaran yang paling nyaman untukmu.</p>
                        <div class="method-grid" style="margin-top:14px">
                            <label class="method"><input type="radio" name="metode" value="transfer" checked> Transfer Bank</label>
                            <label class="method"><input type="radio" name="metode" value="tunai"> Tunai di Box Office</label>
                            <label class="method"><input type="radio" name="metode" value="qris"> QRIS</label>
                        </div>
                    </div>

                    <div class="note-strip">
                        <div style="display:flex;align-items:center;gap:13px">
                            <span class="note-icon ticket-art-icon" aria-hidden="true"><img src="assets/ticket-icon-crop.png?v=1" alt=""></span>
                            <div>
                                <b style="font-size:.85rem">E-Ticket QR otomatis terbit setelah pemesanan</b>
                                <div class="small muted">Tunjukkan QR code di Box Office untuk penukaran gelang NFC mulai pukul 13:00 WIB.</div>
                            </div>
                        </div>
                        <span class="link-arrow">Maks. 4 tiket / akun</span>
                    </div>
                </div>

                <aside class="summary-card" id="ringkasan">
                    <h3 class="section-title-sm"><span class="summary-icon">🎫</span> Ringkasan Tiket</h3>
                    <p class="small muted" style="margin:0">Data pemegang tiket sesuai identitas resmi (KTP/SIM).</p>

                    <div class="summary-block">
                        <label for="nama">Nama Pemegang E-Ticket <span class="req">*</span></label>
                        <input id="nama" name="nama" required placeholder="Raka Pratama" value="<?= e($_POST['nama'] ?? '') ?>">

                        <label for="email">Email Pengiriman QR <span class="req">*</span></label>
                        <input id="email" name="email" type="email" required placeholder="raka@email.com" value="<?= e($_POST['email'] ?? '') ?>">

                        <label for="no_hp">Nomor WhatsApp <span class="req">*</span></label>
                        <input id="no_hp" name="no_hp" type="tel" required placeholder="081234567890" value="<?= e($_POST['no_hp'] ?? '') ?>">
                    </div>

                    <div class="summary-block">
                        <div class="qty-row">
                            <div>
                                <b><?= e($tiket['nama_tiket']) ?></b>
                                <small id="satuan"><?= e($rupiah($hargaSatuan)) ?></small>
                            </div>
                            <div class="qty-control">
                                <button class="qty-btn" type="button" id="kurang" aria-label="Kurangi">&minus;</button>
                                <input id="jumlah" name="jumlah" type="number" min="1" max="<?= (int)$tiket['kuota'] ?>" value="1" required>
                                <button class="qty-btn" type="button" id="tambah" aria-label="Tambah">+</button>
                            </div>
                        </div>
                    </div>

                    <div class="summary-block">
                        <div class="summary-line"><span>Total Tiket (<span id="qtyLabel">1</span>)</span><b id="subtotal"><?= e($rupiah($hargaSatuan)) ?></b></div>
                        <div class="summary-line"><span>Biaya Admin &amp; Platform</span><b>Rp 10.000</b></div>
                        <div class="summary-total"><span>Total Pembayaran</span><strong id="total"><?= e($rupiah($hargaSatuan + 10000)) ?></strong></div>
                        <button class="btn btn-lg" type="submit" style="margin-top:18px">Bayar &amp; Terbitkan E-Ticket Sekarang</button>
                        <p class="small muted" style="text-align:center;margin:11px 0 0">
                            <a href="index.php#tiket">&larr; Kembali ke pilihan tiket</a>
                        </p>
                    </div>
                </aside>
            </div>
        </form>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>

    <script>
        (function () {
            var harga = parseFloat(document.getElementById('hargaSatuan').value) || 0;
            var qty = document.getElementById('jumlah');
            var max = parseInt(qty.max, 10) || 1;
            var fmt = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };
            function update() {
                var n = Math.min(max, Math.max(1, parseInt(qty.value, 10) || 1));
                qty.value = n;
                document.getElementById('qtyLabel').textContent = n;
                document.getElementById('subtotal').textContent = fmt(n * harga);
                document.getElementById('total').textContent = fmt(n * harga + 10000);
            }
            document.getElementById('tambah').addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 1) + 1; update(); });
            document.getElementById('kurang').addEventListener('click', function () { qty.value = (parseInt(qty.value, 10) || 1) - 1; update(); });
            qty.addEventListener('input', update);
            update();
        })();
    </script>
</body>
</html>
