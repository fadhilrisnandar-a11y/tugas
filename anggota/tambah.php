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

// Jika form dikirim
if (isset($_POST['submit_anggota'])) {

    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kelas    = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $alamat   = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);

    // Insert anggota
    $sql = "
        INSERT INTO anggota (nama, kelas, alamat, no_hp, tanggal_daftar)
        VALUES ('$nama', '$kelas', '$alamat', '$no_hp', NOW())
    ";

    if (mysqli_query($koneksi, $sql)) {
        header("Location: anggota.php?success=1");
        exit();
    } else {
        echo "Gagal menambah data: " . mysqli_error($koneksi);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Tambah Anggota</title>
<link rel="stylesheet" href="../assets/css/dashboard.css" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>

<div class="sidebar">
    <div>
        <h2>Dashboard</h2>

            <div class="menu">
            <a href="../dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="../produk/produk.php" ><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php" class="active"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="../simpan pinjam/simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="../simpan pinjam/pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="../riwayat transaksi/riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
           <!--
            <a href="auth/help.php"><i class="fa-solid fa-circle-question"></i> Bantuan</a>-->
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
            </div>
        </div>
    </div>
</div>

<div class="main">

    <h2 class="content-title">Tambah Anggota Baru</h2>

    <div class="form-tambah-produk">
        <form action="tambah.php" method="POST">

            <div>
                <label>Nama Anggota</label>
                <input type="text" name="nama" required>
            </div>

            <div>
                <label>Kelas</label>
                <select name="kelas" required>
                    <option value="">-- Pilih Kelas --</option>
                    <option value="X RPL">X RPL</option>
                    <option value="XI RPL">XI RPL</option>
                    <option value="XII RPL">XII RPL</option>
                    <option value="X TKJ">X TKJ</option>
                    <option value="XI TKJ">XI TKJ</option>
                    <option value="XII TKJ">XII TKJ</option>
                    <option value="X MM">X MM</option>
                    <option value="XI MM">XI MM</option>
                    <option value="XII MM">XII MM</option>
                </select>
            </div>

            <div>
                <label>Alamat</label>
                <textarea name="alamat" rows="3" required></textarea>
            </div>

            <div>
                <label>No HP</label>
                <input type="text" name="no_hp" required>
            </div>

            <button type="submit" name="submit_anggota">Simpan Data</button>
            <a href="anggota.php" class="btn-kembali">Kembali</a>
        </form>
    </div>

</div>

</body>
</html>
