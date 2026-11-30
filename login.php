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
    if ($akun) {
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
    }
    $login_message = 'Akun tidak ditemukan. Periksa email dan password.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="layout/style.css">
</head>
<body>
    <?php include(__DIR__ . "/layout/header.html") ?>

    <main class="wrap form-page">
        <h2>Masuk Akun</h2>
        <?php if ($login_message): ?>
            <div class="flash flash-error"><?= e($login_message) ?></div>
        <?php endif; ?>

        <form class="form-card" method="POST" action="">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>

            <button class="btn" type="submit" name="login">Masuk Sekarang</button>
        </form>
        <p>Belum punya akun tenant? <a href="register.php">Daftar di sini</a>.</p>
    </main>

</body>
</html>
