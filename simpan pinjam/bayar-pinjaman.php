<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
require_once '../config.php';

if (!isset($_GET['id'])) {
    header("Location: simpan-pinjam.php");
    exit();
}

$pinjaman_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Ambil data pinjaman yang disetujui
$pinjaman = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT * FROM pinjaman 
    WHERE id_pinjaman = $pinjaman_id 
      AND id_user = $user_id 
      AND status = 'disetujui'
"));

// Hitung total simpanan
$simpanan = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT COALESCE(SUM(nominal), 0) as total FROM simpanan WHERE id_user = $user_id
"))['total'];

if (!$pinjaman) {
    header("Location: simpan-pinjam.php?error=pinjaman_tidak_ada");
    exit();
}

if ($simpanan < $pinjaman['nominal_pinjaman']) {
    header("Location: simpan-pinjam.php?error=saldo_kurang");
    exit();
}

// Proses pembayaran: kurangi simpanan
mysqli_query($koneksi, "
    INSERT INTO simpanan (id_user, jenis_simpanan, nominal, tanggal_transaksi) 
    VALUES ($user_id, 'pembayaran_pinjaman', -{$pinjaman['nominal_pinjaman']}, NOW())
");

// Update status pinjaman jadi lunas
mysqli_query($koneksi, "
    UPDATE pinjaman SET status = 'lunas' WHERE id_pinjaman = $pinjaman_id
");

header("Location: simpan-pinjam.php?success=bayar");
exit();
?>