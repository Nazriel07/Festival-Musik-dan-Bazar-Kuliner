<?php

$hostname = "localhost";
$username = "root";
$password = "";
$database_name = "festival_musik_dan_bazar";

$DB =mysqli_connect($hostname, $username, $password, $database_name);

if($DB->connect_error) {
    echo "koneksi database rusak";
    die("error!");
}
?>