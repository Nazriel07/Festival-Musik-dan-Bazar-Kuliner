<?php
$hostname      = "localhost";
$username      = "root";
$password      = "";
$database_name = "beat_and_eat";

$DB = mysqli_connect($hostname, $username, $password, $database_name);
if (!$DB) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($DB, "utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
