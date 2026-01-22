<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

// Cek login
if (!isset($_SESSION['username'])) {
    header("Location: produk/produk.php?status=success&message=Produk berhasil dihapus");

    exit();
}

// Ambil id dari query param
$id_produk = $_GET['id'] ?? null;

if ($id_produk === null) {
    header("Location: produk.php?status=error&message=ID produk tidak ditemukan");
    exit();
}

// Ambil data produk dulu untuk hapus file gambarnya (optional tapi direkomendasikan)
$query = mysqli_prepare($koneksi, "SELECT gambar FROM produk WHERE id_produk = ?");
mysqli_stmt_bind_param($query, "i", $id_produk);
mysqli_stmt_execute($query);
mysqli_stmt_bind_result($query, $gambar);
mysqli_stmt_fetch($query);
mysqli_stmt_close($query);

// Hapus file gambar jika ada
if ($gambar && file_exists("../uploads/produk/" . $gambar)) {
    unlink("../uploads/produk/" . $gambar);
}

// Hapus produk dari database
if (deleteProduct($koneksi, $id_produk)) {
    header("Location: produk.php?status=success&message=Produk berhasil dihapus");
} else {
    header("Location: produk.php?status=error&message=Gagal menghapus produk");
}
exit();
?>
