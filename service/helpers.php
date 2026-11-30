<?php
require_once __DIR__ . '/database.php';

// Cek apakah schema sudah di-import
$setup_check = mysqli_query($DB, "SHOW TABLES LIKE 'akun'");
if (!$setup_check || mysqli_num_rows($setup_check) === 0) {
    die("<div style='font-family:sans-serif;padding:24px;background:#fff3cd;color:#664d03;border:1px solid #ffecb5;border-radius:8px'>
        <b>Database belum siap.</b><br>
        Import dulu file <code>sql/beat_and_eat.sql</code> ke database <code>beat_and_eat</code> lewat phpMyAdmin atau:<br>
        <code>mysql -u root beat_and_eat &lt; sql/beat_and_eat.sql</code>
    </div>");
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function db_query(string $sql, array $params = [])
{
    global $DB;
    $stmt = mysqli_prepare($DB, $sql);
    if (!$stmt) {
        die("Query error: " . mysqli_error($DB));
    }
    if ($params) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

function db_all(string $sql, array $params = []): array
{
    $result = db_query($sql, $params);
    return mysqli_fetch_all($result, MYSQLI_ASSOC) ?: [];
}

function db_one(string $sql, array $params = []): ?array
{
    $result = db_query($sql, $params);
    $row = mysqli_fetch_assoc($result);
    return $row ?: null;
}

function db_exec(string $sql, array $params = []): int
{
    global $DB;
    $stmt = mysqli_prepare($DB, $sql);
    if (!$stmt) {
        die("Query error: " . mysqli_error($DB));
    }
    if ($params) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    if (stripos(ltrim($sql), 'INSERT') === 0) {
        return mysqli_insert_id($DB);
    }
    return mysqli_affected_rows($DB);
}

function redirect(string $url): void
{
    header("Location: " . $url);
    exit;
}

function is_login(): bool
{
    return !empty($_SESSION['id_akun']);
}

function role(): string
{
    return $_SESSION['role'] ?? '';
}

function require_login(string $root = ''): void
{
    if (!is_login()) {
        redirect($root . 'login.php');
    }
}

function require_role(string $needed, string $root = ''): void
{
    require_login($root);
    if (role() !== $needed) {
        redirect($root . 'dashboard.php');
    }
}

function set_flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Setelah hapus data: kalau tabel jadi kosong, reset AUTO_INCREMENT ke 1.
 * Kalau masih ada data, counter sengaja dibiarkan (misal 3 data, hapus 1,
 * nomor berikutnya tetap 4 — ID lama tidak dipakai ulang).
 */
function reset_auto_increment_if_empty(string $tabel): void
{
    global $DB;

    // whitelist supaya nama tabel nggak bisa disuntik
    $diizinkan = [
        'akun', 'pengunjung', 'pemesanan', 'pembayaran', 'detail_pemesanan',
        'tiket', 'artis', 'panggung', 'jadwal_acara', 'tenant', 'produk',
        'kategori_kuliner',
    ];
    if (!in_array($tabel, $diizinkan, true)) {
        return;
    }

    $hasil = mysqli_query($DB, "SELECT COUNT(*) AS n FROM `$tabel`");
    $baris = mysqli_fetch_assoc($hasil);
    if ((int)$baris['n'] === 0) {
        mysqli_query($DB, "ALTER TABLE `$tabel` AUTO_INCREMENT = 1");
    }
}

function role_info(): array
{
    if (!is_login()) {
        return [
            'key'         => 'pengunjung',
            'label'       => 'Pengunjung',
            'warna'       => '#6a00ff',
            'gelap'       => '#3700cc',
            'deskripsi'   => 'Jelajahi acara, pesan tiket, dan lihat bazar kuliner.',
            'panel'       => 'Area Pengunjung',
        ];
    }
    if (role() === 'admin') {
        return [
            'key'         => 'admin',
            'label'       => 'Admin',
            'warna'       => '#00897b',
            'gelap'       => '#00695c',
            'deskripsi'   => 'Kelola data festival, tiket, dan transaksi.',
            'panel'       => 'Panel Admin',
        ];
    }
    return [
        'key'         => 'tenant',
        'label'       => 'Tenant',
        'warna'       => '#d80073',
        'gelap'       => '#a50040',
        'deskripsi'   => 'Kelola produk kuliner milik Anda.',
        'panel'       => 'Panel Tenant',
    ];
}
