<?php
// Koneksi ke database
$koneksi = mysqli_connect("localhost", "root", "", "db_koperasi");

// Cek koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
