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
    <title>Daftar Tenant</title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Daftar Tenant</h2>
        <?php if ($register_message): ?>
            <div class="flash flash-error"><?= e($register_message) ?></div>
        <?php endif; ?>

        <form class="form-card" method="POST" action="">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>

            <label for="nama_tenant">Nama Tenant</label>
            <input id="nama_tenant" name="nama_tenant" required value="<?= e($_POST['nama_tenant'] ?? '') ?>">

            <label for="kontak">Kontak</label>
            <input id="kontak" name="kontak" value="<?= e($_POST['kontak'] ?? '') ?>">

            <button class="btn" type="submit" name="register">Daftar Sekarang</button>
        </form>
        <p>Sudah punya akun? <a href="login.php">Login di sini</a>.</p>
    </main>

</body>
</html>
