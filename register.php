<?php
/*
============================================================
KODE LAMA (ARSIP - JANGAN DIHAPUS)
Disimpan sebagai komentar supaya bisa dilihat perubahannya.
============================================================
include "service/database.php";

$register_message = "";

if(isset($_POST['register'])){
    $username = $_POST["username"];
    $password = $_POST["password"];

    $sql = "INSERT INTO users (username, password) VALUES
    ('$username', '$password')";

    if($DB->query($sqlw)){
        $register_message = "daftar akun berhasil, silahkan login";
    }else{
        $register_message = "daftar akun gagal, silahkan cocba lagi";
    }

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Document</title>
</head>
<body>
    <?php include "layout/header.html"?>

    <h3>DAFTAR AKUN</h3>
    <i><?= $register_message ?></i>

    <form action="register.php" method="POST">
	    <input type="text" placeholder="username" name="username"/>
		<input type="password" placeholder="password" name="password"/>
		<button type="submit" name="register">daftar sekarang</button>
	</form>

	<?php include "layout/footer.html"?>
</body>
</html>
============================================================
*/

require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$register_message = '';
if (isset($_POST['register'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $nama_tenant = trim($_POST['nama_tenant'] ?? '');
    $kontak = trim($_POST['kontak'] ?? '');

    if ($email === '' || $password === '' || $nama_tenant === '') {
        $register_message = 'Email, password, dan nama tenant wajib diisi.';
    } elseif (db_one("SELECT id_akun FROM akun WHERE email = ?", [$email])) {
        $register_message = 'Email sudah terdaftar. Gunakan email lain.';
    } else {
        mysqli_begin_transaction($DB);
        try {
            $id_akun = db_exec(
                "INSERT INTO akun (email, password, role) VALUES (?, ?, 'tenant')",
                [$email, $password]
            );
            db_exec(
                "INSERT INTO tenant (id_akun, nama_tenant, kontak) VALUES (?, ?, ?)",
                [$id_akun, $nama_tenant, $kontak]
            );
            mysqli_commit($DB);
            set_flash('Daftar tenant berhasil. Silakan login.', 'success');
            redirect('login.php');
        } catch (Throwable $err) {
            mysqli_rollback($DB);
            $register_message = 'Daftar gagal: ' . $err->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Tenant — BNEAT</title>
    <link rel="stylesheet" href="layout/style.css?v=41">
    <link rel="icon" type="image/png" href="layout/icon.png?v=2">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page auth-page">
        <div class="auth-wrap">
            <div class="auth-shell">
                <section class="auth-visual">
                    <div class="auth-brand">
                        <span class="brand-mark"><img src="layout/icon.png?v=2" alt=""></span>
                        <img class="auth-logo" src="layout/logo.png?v=2" alt="BNEAT">
                    </div>
                    <h1>Satu Ekosistem untuk Penonton, Tenant &amp; Musisi.</h1>
                    <p>Daftar sekarang untuk mengelola booth kuliner secara digital, menerima pesanan pre-order, dan mengatur stok menu tanpa antre.</p>

                    <div class="auth-features">
                        <div class="feature-mini">
                            <span class="feature-icon">▦</span>
                            <span><b>Akun Tenant (Merchant)</b><small>Terima pesanan pre-order, kelola stok menu</small></span>
                        </div>
                        <div class="feature-mini">
                            <span class="feature-icon">🍜</span>
                            <span><b>Akun Pengunjung</b><small>Tidak perlu daftar untuk membeli tiket &amp; menu</small></span>
                        </div>
                    </div>

                    <div class="auth-visual-foot">
                        <span>Data tersimpan aman di database</span>
                        <a href="dashboard.php" style="color:var(--teal)">Lihat Dashboard Utama &rarr;</a>
                    </div>
                </section>

                <section class="auth-form-side">
                    <nav class="auth-tabs">
                        <a href="login.php">Masuk Akun</a>
                        <a href="register.php" class="active">Daftar Baru</a>
                    </nav>

                    <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:12px">
                        <div>
                            <h2>Daftar Akun Baru</h2>
                            <p class="auth-sub">Lengkapi data untuk mengaktifkan akun tenant kuliner.</p>
                        </div>
                        <span class="small muted" style="white-space:nowrap">Sudah punya akun? <a href="login.php">Masuk</a></span>
                    </div>

                    <?php if ($register_message): ?>
                        <div class="flash flash-error"><?= e($register_message) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" id="registerForm">
                        <label for="nama_tenant">Nama Tenant <span class="req">*</span></label>
                        <input id="nama_tenant" name="nama_tenant" required
                               placeholder="Contoh: Kopi Senja"
                               value="<?= e($_POST['nama_tenant'] ?? '') ?>">

                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 12px">
                            <div>
                                <label for="email">Alamat Email <span class="req">*</span></label>
                                <input id="email" name="email" type="email" required autocomplete="email"
                                       placeholder="raka@email.com" value="<?= e($_POST['email'] ?? '') ?>">
                            </div>
                            <div>
                                <label for="kontak">Nomor WhatsApp</label>
                                <input id="kontak" name="kontak" type="tel"
                                       placeholder="081234567890" value="<?= e($_POST['kontak'] ?? '') ?>">
                            </div>
                        </div>

                        <label for="password">Kata Sandi <span class="req">*</span></label>
                        <div class="password-field">
                            <input id="password" name="password" type="password" required minlength="8"
                                   autocomplete="new-password" placeholder="Min. 8 karakter">
                            <button class="password-toggle" type="button" data-target="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">👁</button>
                        </div>
                        <span class="hint">Minimal 8 karakter. Gunakan kombinasi huruf dan angka.</span>

                        <label for="konfirmasi">Konfirmasi Kata Sandi <span class="req">*</span></label>
                        <div class="password-field">
                            <input id="konfirmasi" type="password" required minlength="8"
                                   autocomplete="new-password" placeholder="Ulangi kata sandi">
                            <button class="password-toggle" type="button" data-target="konfirmasi" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">👁</button>
                        </div>

                        <label style="display:flex;align-items:flex-start;gap:9px;font-weight:500;margin-top:16px;color:var(--muted)">
                            <input type="checkbox" required style="margin-top:3px">
                            <span>Saya menyetujui <a href="#">Syarat &amp; Ketentuan Festival</a> serta kebijakan privasi cashless wallet.</span>
                        </label>

                        <button class="btn btn-lg" type="submit" name="register">Daftar Sekarang &rarr;</button>
                    </form>

                    <div class="auth-divider">atau daftar cepat dengan</div>
                    <div class="auth-social">
                        <a href="#" onclick="return false">◎ Daftar dengan Google</a>
                        <a href="#" onclick="return false">▣ Daftar dengan Apple ID</a>
                    </div>

                    <p class="auth-foot">&larr; <a href="index.php">Kembali ke Halaman Utama Festival</a></p>
                </section>
            </div>
        </div>
    </main>

    <?php include(__DIR__ . "/layout/footer.html") ?>

    <script>
        document.querySelectorAll('.password-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.target);
                if (!input) return;
                var tampilkan = input.type === 'password';
                input.type = tampilkan ? 'text' : 'password';
                btn.textContent = tampilkan ? '🙈' : '👁';
                btn.setAttribute('aria-label', tampilkan ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                btn.setAttribute('title', tampilkan ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        });

        document.getElementById('registerForm').addEventListener('submit', function (ev) {
            var pass = document.getElementById('password').value;
            var confirm = document.getElementById('konfirmasi').value;
            if (pass !== confirm) {
                ev.preventDefault();
                alert('Konfirmasi kata sandi tidak cocok.');
                document.getElementById('konfirmasi').focus();
            }
        });
    </script>
</body>
</html>
