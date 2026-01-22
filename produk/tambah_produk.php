<?php
session_start();

// Cek login & role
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


// Jika tombol submit ditekan
if (isset($_POST['submit_produk'])) {

    $nama_produk = mysqli_real_escape_string($koneksi, $_POST['nama_produk']);
    $harga       = (int) $_POST['harga'];
    $stok        = (int) $_POST['stok'];
    $deskripsi   = mysqli_real_escape_string($koneksi, $_POST['deskripsi']);

    // -------------------------
    // UPLOAD GAMBAR
    // -------------------------
    $nama_gambar = null;

    if (!empty($_FILES['gambar']['name'])) {

        $folder = "../uploads/produk/";
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $nama_gambar = "produk_" . time() . "." . $ext;

        move_uploaded_file($_FILES['gambar']['tmp_name'], $folder . $nama_gambar);
    }

    // -------------------------
    // INSERT KE DATABASE
    // -------------------------
    $sql = "
        INSERT INTO produk (nama_produk, harga, stok, deskripsi, gambar, tanggal_input)
        VALUES ('$nama_produk', '$harga', '$stok', '$deskripsi', '$nama_gambar', NOW())
    ";

    $query = mysqli_query($koneksi, $sql);

    if ($query) {
        header("Location: produk.php?success=1");
        exit();
    } else {
        echo "Gagal menyimpan data: " . mysqli_error($koneksi);
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Tambah Produk</title>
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
            <a href="../produk/produk.php" class="active"><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="../riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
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
                <p><?= ucfirst(htmlspecialchars($role)) ?></p>
            </div>
        </div>
    </div>
</div>


<div class="main">

    <h2 class="content-title">Tambah Produk Baru</h2>

  
    <div class="form-tambah-produk">
        <form action="tambah_produk.php?action=add" method="post" enctype="multipart/form-data">

            <div>
                <label for="nama_produk">Nama Produk</label>
                <input type="text" id="nama_produk" name="nama_produk" required>
            </div>

            <div class="form-group-inline">
                <div>
                    <label for="harga">Harga (Rp)</label>
                    <input type="number" id="harga" name="harga" placeholder="Contoh: 2000" min="0" required>
                </div>
                <div>
                    <label for="stok">Stok</label>
                    <input type="number" id="stok" name="stok" placeholder="Jumlah Stok" min="0" required>
                </div>
            </div>

                

            <div>
                <label for="gambar">Gambar Produk</label>
                <input type="file" id="gambar" name="gambar" accept="image/*">
            </div>

            <button type="submit" name="submit_produk">Simpan Data</button>
            <a href="produk.php" class="btn-kembali">Kembali</a>
        </form>
    </div>

</div>

</body>
</html>