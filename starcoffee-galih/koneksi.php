<?php
$host = "localhost";     // ganti sesuai server
$user = "root";          // username MySQL
$pass = "";              // password MySQL
$db   = "db_coffeshop";       // nama database

$koneksi = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>