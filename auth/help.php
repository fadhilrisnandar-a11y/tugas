<?php

session_start();


if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'user'])) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config.php';
require_once '../functions.php';

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';

// Pagination
$limit = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna Koperasi'; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bantuan</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<div class="sidebar">
        <div> 
        <h2>Dashboard</h2>
             <div class="menu">
            <a href="../dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="../produk/produk.php" ><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="../simpan pinjam/simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="../simpan pinjam/pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="../riwayat transaksi/riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
            <a href="../auth/help.php" class="active"><i class="fa-solid fa-circle-question"></i> Bantuan</a>
        </div>
    </div>

    <div class="bottom-section">
        <a href="../auth/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
        <div class="profile-info">
            <i class="fa-solid fa-circle-user"></i>
            <div class="profile-text">
                <h4><?= htmlspecialchars($current_nama) ?></h4>
                <p><?= ucfirst(htmlspecialchars($role)) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="main">
   <div class="content-box help-box">
    <h2 class="section-title">Akun</h2>

<a href="#" class="item">
    <div class="left"><i class="fa-regular fa-id-card"></i> <span>Data Pribadi</span></div>
    
</a>

<a href="#" class="item">
    <div class="left"><i class="fa-regular fa-bookmark"></i> <span>Tersimpan</span></div>
   
</a>

<a href="#" class="item">
    <div class="left"><i class="fa-regular fa-clock"></i> <span>Riwayat Aktivitas</span></div>
   
</a>

<h2 class="section-title">Lainnya</h2>

<a href="#" class="item">
    <div class="left"><i class="fa-solid fa-phone"></i> <span>Bantuan</span></div>
    
</a>

<a href="#" class="item">
    <div class="left"><i class="fa-solid fa-shield-halved"></i> <span>Kebijakan Privasi</span></div>
  
</a>

<a href="../auth/logout.php" class="item">
    <div class="left"><i class="fa-solid fa-right-from-bracket"></i> <span>Keluar</span></div>
  
</a>


   
</div>

</div>

</body>
</html>
