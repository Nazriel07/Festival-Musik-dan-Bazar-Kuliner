<?php
/*
============================================================
KODE LAMA (ARSIP - JANGAN DIHAPUS)
Disimpan sebagai komentar supaya bisa dilihat perubahannya.
============================================================
include "service/database.php";

$login_message = "";

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE
    username = '$username' AND password = '$password'
    ";

    $result = $DB->query($sql);

    if($result->num_rows > 0){
        $data = $result->fetch_assoc();

        header("location: dashboard.php");

    }else{
        $login_message = "Akun Tidak Ditemukan";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Login</title>
</head>
<body>
    <?php include "layout/header.html"?>

    <h3>MASUK AKUN</h3>

    <i><?= $login_message ?></i>

    <form action="login.php" method="POST">
	    <input type="text" placeholder="username" name="username"/>
		<input type="password" placeholder="password" name="password"/>
		<button type="submit" name="login">masuk sekarang</button>
	</form>

	<?php include "layout/footer.html"?>
</body>
</html>
============================================================
*/

require_once __DIR__ . '/service/helpers.php';
$BASE = '';

$login_message = '';
if (is_login()) {
    redirect('dashboard.php');
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $akun = db_one("SELECT * FROM akun WHERE email = ? AND password = ?", [$email, $password]);
    if ($akun && $akun['status_akun'] !== 'aktif') {
        $login_message = 'Akun tidak aktif. Hubungi admin.';
    } elseif ($akun) {
        $_SESSION['id_akun'] = (int)$akun['id_akun'];
        $_SESSION['role'] = $akun['role'];
        if ($akun['role'] === 'tenant') {
            $tenant = db_one("SELECT id_tenant, nama_tenant FROM tenant WHERE id_akun = ?", [$akun['id_akun']]);
            if ($tenant) {
                $_SESSION['id_tenant'] = (int)$tenant['id_tenant'];
                $_SESSION['nama_tenant'] = $tenant['nama_tenant'];
            }
        }
        set_flash('Selamat datang, ' . $akun['email'] . '!', 'success');
        redirect('dashboard.php');
    } else {
        $login_message = 'Akun tidak ditemukan. Periksa email dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Akun — BNEAT</title>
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
                    <h1>Satu Akun untuk Tiket Konser, Jadwal Musik &amp; Kuliner Tanpa Antre.</h1>
                    <p>Masuk ke dashboard pribadimu untuk mengakses QR E-Ticket, top up saldo gelang SoundBite Pay, serta mengatur pengingat jadwal musisi favoritmu.</p>

                    <div class="auth-features">
                        <div class="feature-mini">
                            <span class="feature-icon">▦</span>
                            <span><b>E-Ticket &amp; Gelang NFC</b><small>Penukaran instan &amp; transaksi cashless</small></span>
                        </div>
                        <div class="feature-mini">
                            <span class="feature-icon">🍜</span>
                            <span><b>Pre-Order 80+ Tenant</b><small>Pesan dari panggung, ambil saat siap</small></span>
                        </div>
                    </div>

                    <div class="auth-visual-foot">
                        <span>© 2026 SoundBite Festival Indonesia</span>
                        <span>Bandung &bull; 18&ndash;20 Desember</span>
                    </div>
                </section>

                <section class="auth-form-side">
                    <nav class="auth-tabs">
                        <a href="login.php" class="active">Masuk Akun</a>
                        <a href="register.php">Daftar Baru</a>
                    </nav>

                    <h2>Selamat Datang Kembali</h2>
                    <p class="auth-sub">Masukkan email dan kata sandi akun yang terdaftar.</p>

                    <?php if ($login_message): ?>
                        <div class="flash flash-error"><?= e($login_message) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <label for="email">Email atau Nomor WhatsApp</label>
                        <input id="email" name="email" type="email" required autocomplete="username"
                               placeholder="nazriel@gmail.com / 08161728127"
                               value="<?= e($_POST['email'] ?? '') ?>">

                        <label for="password">Kata Sandi</label>
                        <div class="password-field">
                            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••">
                            <button class="password-toggle" type="button" data-target="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">👁</button>
                        </div>

                        <div class="auth-remember">
                            <label><input type="checkbox" name="ingat" value="1"> Ingat saya di perangkat ini</label>
                            <a href="cek_pesanan.php" class="small">Lupa kata sandi?</a>
                        </div>

                        <button class="btn btn-lg" type="submit" name="login">Masuk Sekarang</button>
                    </form>

                    <div class="auth-divider">atau lanjutkan dengan</div>
                    <div class="auth-social">
                        <a href="#" onclick="return false">◎ Google Account</a>
                        <a href="#" onclick="return false">▣ Apple ID</a>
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
    </script>
</body>
</html>
