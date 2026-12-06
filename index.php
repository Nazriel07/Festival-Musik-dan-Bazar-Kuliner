<?php
require_once __DIR__ . '/service/helpers.php';
$BASE = '';
$info = role_info();

$artis   = db_all("SELECT * FROM artis ORDER BY id_artis DESC LIMIT 6");
$panggung = db_all("SELECT * FROM panggung ORDER BY id_panggung");
$jadwal  = db_all("
    SELECT j.*, a.nama_artis, a.foto, p.nama_panggung
    FROM jadwal_acara j
    JOIN artis a ON a.id_artis = j.id_artis
    JOIN panggung p ON p.id_panggung = j.id_panggung
    ORDER BY j.tanggal, j.jam_mulai
");
$tiket   = db_all("SELECT * FROM tiket ORDER BY id_tiket");

$terlaris = db_one("
    SELECT d.id_tiket, SUM(d.jumlah) AS terjual
    FROM detail_pemesanan d
    GROUP BY d.id_tiket
    ORDER BY terjual DESC, d.id_tiket ASC
    LIMIT 1
");
$idTerlaris = ($terlaris && (int)$terlaris['terjual'] > 0) ? (int)$terlaris['id_tiket'] : 0;

$kuliner = db_all("
    SELECT pr.*, t.nama_tenant, k.nama_kategori
    FROM produk pr
    JOIN tenant t ON t.id_tenant = pr.id_tenant
    JOIN kategori_kuliner k ON k.id_kategori = pr.id_kategori
    ORDER BY k.nama_kategori, pr.nama_produk
");

$planTags = ['REGULAR ENTRY', 'FULL EXPERIENCE', 'ULTIMATE COMFORT'];
$planClass = ['', 'pink', 'gold'];
$planPerks = [
    ['Akses 1 hari (pilih Day 1/2/3)', 'Akses penuh area bazar kuliner', 'Gelang NFC SoundBite Pay'],
    ['Akses penuh 3 hari festival', 'Gratis voucher kuliner', 'Jalur masuk fast-track'],
    ['Viewing deck depan panggung', 'Voucher kuliner spesial', 'VIP AC lounge & charging'],
];
$artGrads = ['art-1', 'art-2', 'art-3', 'art-4', 'art-5', 'art-6'];

$rupiah = fn($v) => 'Rp ' . number_format((float)$v, 0, ',', '.');
$jam = fn($v) => substr((string)$v, 0, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BNEAT</title>
    <link rel="stylesheet" href="layout/style.css?v=50">
    <link rel="icon" type="image/png" href="layout/icon.png?v=4">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap">

        <section class="hero">
            <div class="hero-inner wrap">
                <div>
                    <h1>Satu Panggung,<br><span class="hero-accent">Seribu Rasa &amp; Irama.</span></h1>
                    <p class="hero-desc">Nikmati penampilan puluhan musisi papan atas sambil menjelajahi puluhan tenant kuliner legendaris dengan sistem pre-order tanpa antre.</p>

                    <span class="eyebrow"><span class="dot"></span> Bandung &bull; 18&ndash;20 Desember 2026 &bull; Lapangan Gasibu &amp; Gedung Sate</span>

                    <div class="countdown" id="countdown" data-target="2026-12-18T12:00:00+07:00">
                        <div class="count-box"><b id="cd-day">12</b><span>Hari</span></div>
                        <div class="count-box"><b id="cd-hour">00</b><span>Jam</span></div>
                        <div class="count-box"><b id="cd-min">00</b><span>Menit</span></div>
                        <span class="count-sep">menuju pintu pertama dibuka</span>
                    </div>

                    <div class="btn-row">
                        <a class="btn" href="#tiket"><img class="ticket-btn-icon" src="assets/ticket-icon-crop.png?v=2" alt="" aria-hidden="true"> Beli Tiket Sekarang</a>
                        <a class="btn btn-outline" href="kuliner.php"><img class="culinary-btn-icon" src="assets/culinary-icon.png?v=1" alt="" aria-hidden="true"> Jelajahi Kuliner</a>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="acara">
            <div class="section-head">
                <div>
                    <h2>Lineup Utama &amp; Pratinjau Lagu</h2>
                    <p class="section-sub">Jadwal panggung dan artis yang tampil di BNEAT.</p>
                </div>
                <a class="link-arrow" href="#jadwal">Lihat jadwal lengkap &rarr;</a>
            </div>

            <?php if (!$jadwal): ?>
                <div class="kosong">Belum ada lineup acara.</div>
            <?php else: ?>
                <div class="lineup-grid">
                    <?php foreach (array_slice($jadwal, 0, 4) as $i => $j): ?>
                        <article class="lineup-card">
                            <?php
                            $cover = (!empty($j['foto']) && is_file(__DIR__ . '/' . $j['foto']))
                                ? $j['foto']
                                : null;
                            ?>
                            <div class="art <?= $cover ? 'art-cover' : e($artGrads[$i % count($artGrads)]) ?>">
                                <?php if ($cover): ?>
                                    <img class="art-img" src="<?= e($cover) ?>" alt="<?= e($j['nama_artis']) ?>">
                                <?php endif; ?>
                                <span class="day-tag">DAY <?= min(3, max(1, (int)substr($j['tanggal'], 8, 2) - 17)) ?> &bull; <?= e(strtoupper($j['nama_panggung'])) ?></span>
                            </div>
                            <div class="lineup-meta">
                                <div>
                                    <b><?= e($j['nama_artis']) ?></b>
                                    <small><?= e($jam($j['jam_mulai'])) ?> &ndash; <?= e($jam($j['jam_selesai'])) ?> WIB</small>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section" id="jadwal">
            <div class="section-head">
                <div>
                    <h2>Jadwal Acara Lengkap</h2>
                    <p class="section-sub">Semua penampilan berurut berdasarkan tanggal dan jam.</p>
                </div>
                <?php if (is_login() && role() === 'admin'): ?>
                    <a class="btn btn-sm" href="admin/master.php?e=jadwal">Tambah Jadwal</a>
                <?php endif; ?>
            </div>
            <?php if (!$jadwal): ?>
                <div class="kosong">Belum ada jadwal acara.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Artis</th><th>Panggung</th><th>Tanggal</th><th>Jam</th></tr></thead>
                        <tbody>
                            <?php foreach ($jadwal as $j): ?>
                                <tr>
                                    <td><b><?= e($j['nama_artis']) ?></b></td>
                                    <td><?= e($j['nama_panggung']) ?></td>
                                    <td><?= e($j['tanggal']) ?></td>
                                    <td><?= e($jam($j['jam_mulai'])) ?> &ndash; <?= e($jam($j['jam_selesai'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="section" id="tiket">
            <div class="section-head">
                <div>
                    <h2>Pilihan Tiket &amp; Paket Kuliner</h2>
                    <p class="section-sub">Semua tiket terhubung dengan Gelang NFC Cashless SoundBite Pay.</p>
                </div>
                <?php if (is_login() && role() === 'admin'): ?>
                    <a class="btn btn-sm" href="admin/master.php?e=tiket">Kelola Tiket</a>
                <?php endif; ?>
            </div>

            <?php if (!$tiket): ?>
                <div class="kosong">
                    Belum ada tiket yang dijual.
                    <?php if (is_login() && role() === 'admin'): ?>
                        Klik tombol <b>Kelola Tiket</b> untuk membuat tiket baru.
                    <?php else: ?>
                        Tiket akan muncul di sini setelah admin menambahkannya.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="ticket-grid">
                    <?php foreach ($tiket as $i => $t): ?>
                        <?php $featured = (int)$t['id_tiket'] === $idTerlaris; ?>
                        <article class="ticket-card <?= $featured ? 'featured' : '' ?>">
                            <?php if ($featured): ?><span class="ribbon">PALING LARIS</span><?php endif; ?>
                            <span class="plan-tag <?= e($planClass[$i % 3]) ?>"><?= e($planTags[$i % 3]) ?></span>
                            <h3 class="ticket-name"><?= e($t['nama_tiket']) ?></h3>
                            <div class="ticket-price"><?= e($rupiah($t['harga'])) ?></div>
                            <span class="ticket-period">Sisa kuota: <?= (int)$t['kuota'] ?> tiket</span>
                            <ul class="check-list">
                                <?php foreach ($planPerks[$i % 3] as $perk): ?><li><?= e($perk) ?></li><?php endforeach; ?>
                            </ul>
                            <a class="btn <?= $featured ? '' : 'btn-outline' ?> btn-block" href="beli.php?id=<?= (int)$t['id_tiket'] ?>">Pilih <?= e($t['nama_tiket']) ?></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="note-strip">
                <div style="display:flex;align-items:center;gap:13px">
                    <span class="note-icon ticket-art-icon" aria-hidden="true"><img src="assets/ticket-icon-crop.png?v=1" alt=""></span>
                    <div>
                        <b style="font-size:.85rem">E-Ticket QR otomatis terbit setelah pembayaran</b>
                        <div class="small muted">Tunjukkan QR code di Box Office untuk penukaran gelang NFC mulai pukul 13:00 WIB.</div>
                    </div>
                </div>
                <a class="link-arrow" href="cek_pesanan.php">Cek tiket / pesanan &rarr;</a>
            </div>
        </section>

        <section class="section" id="kuliner">
            <div class="section-head">
                <div>
                    <h2>Bazar Kuliner</h2>
                    <p class="section-sub">Pre-order menu favorit, ambil di booth tanpa antre.</p>
                </div>
                <a class="link-arrow" href="kuliner.php">Lihat semua menu &rarr;</a>
            </div>

            <?php if (is_login() && role() === 'tenant'): ?>
                <div class="btn-row" style="margin:0 0 14px">
                    <a class="btn btn-sm btn-outline" href="tenant/kategori.php">Kelola Kategori</a>
                    <a class="btn btn-sm btn-outline" href="tenant/produk.php">Kelola Produk Saya</a>
                </div>
            <?php endif; ?>

            <?php if (!$kuliner): ?>
                <div class="kosong">
                    Belum ada produk kuliner.
                    <?php if (is_login() && role() === 'tenant'): ?>
                        Klik <b>Kelola Produk Saya</b> untuk menambah produk.
                    <?php elseif (!is_login()): ?>
                        Tenant bisa mendaftar lewat menu <b>Masuk / Daftar</b>.
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach (array_slice($kuliner, 0, 4) as $p): ?>
                        <article class="card">
                            <span class="badge"><?= e($p['nama_kategori']) ?></span>
                            <h3 style="margin-top:10px"><?= e($p['nama_produk']) ?></h3>
                            <p class="harga"><?= e($rupiah($p['harga'])) ?></p>
                            <p class="small muted">Oleh <?= e($p['nama_tenant']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="section" id="cara">
            <div class="section-head"><div><h2>Cara Pesan Tiket</h2></div></div>
            <div class="card">
                <ol class="langkah">
                    <li>Pilih tiket di bagian <b>Pilihan Tiket</b>, lalu klik <b>Pilih</b>.</li>
                    <li>Isi nama, email, jumlah tiket, dan metode pembayaran.</li>
                    <li>Setelah berhasil, catat <b>kode pesanan</b> yang muncul.</li>
                    <li>Buka menu <b>Cek Pesanan</b>, masukkan kode + email untuk melihat status bayar.</li>
                </ol>
                <p class="small muted" style="margin-bottom:0">Pengunjung tidak perlu akun &mdash; cukup pakai email saat membeli.</p>
            </div>
        </section>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>

    <script>
        (function () {
            var el = document.getElementById('countdown');
            if (!el) return;
            var target = new Date(el.dataset.target).getTime();
            function tick() {
                var diff = Math.max(0, target - Date.now());
                var d = Math.floor(diff / 86400000);
                var h = Math.floor(diff / 3600000) % 24;
                var m = Math.floor(diff / 60000) % 60;
                document.getElementById('cd-day').textContent = String(d).padStart(2, '0');
                document.getElementById('cd-hour').textContent = String(h).padStart(2, '0');
                document.getElementById('cd-min').textContent = String(m).padStart(2, '0');
            }
            tick();
            setInterval(tick, 30000);
        })();
    </script>
</body>
</html>
