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


// --- Ambil Data Statistik Anggota ---
// Catatan: Anda perlu memastikan fungsi-fungsi ini ada di 'functions.php' dan terhubung dengan database yang benar.
$total_anggota_db = countTotalAnggota($koneksi); // Jumlah anggota dari database
$total_members = 300; // Contoh statis, sesuaikan jika ada fungsi untuk mengambil data "Members"

$limit = 6;
$page = $_GET['page'] ?? 1;
$offset = ($page - 1) * $limit;
$action = $_GET['action'] ?? 'view';

$error_message = null;
$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna Koperasi';


if ($action === 'view') {
    $anggota = getAnggota($koneksi, $limit, $offset);
    // $total_anggota sudah diambil di awal $total_anggota_db
    $total_pages = ceil($total_anggota_db / $limit);
} else {
    $anggota = [];
    $total_pages = 1;
}

// Tambah anggota
if ($action === 'add' && isset($_POST['submit_anggota'])) {
    $nama = $_POST['nama'] ?? '';
    $jurusan = $_POST['jurusan'] ?? '';
    $nohp = $_POST['nohp'] ?? '';
    $email = $_POST['email'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $status = $_POST['status'] ?? 'aktif';

    if (!empty($nama)) {
        if (addAnggota($koneksi, $nama, $jurusan, $nohp, $email, $alamat, $status)) {
            header("Location: anggota.php?status=success");
            exit();
        } else {
            $error_message = "Gagal menyimpan anggota ke database.";
        }
    } else {
        $error_message = "Nama anggota harus diisi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Anggota Koperasi</title>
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
                <p><?= ucfirst(htmlspecialchars($role)) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="main">

    <div class="header">
       
        <div class="search-box">
            <i class="fas fa-search icon"></i>
            <input type="text" placeholder="Cari anggota...">
        </div>
    </div>

    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="icon-circle">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="stat-info">
                <p>Total Anggota</p>
                <h3><?= number_format($total_anggota_db, 0, ',', '.') ?></h3>
            </div>
        </div>
        
       
    </div>
    <div class="content-box">

    <table class="table-anggota">
        <a href="tambah.php" class="add-product-btn"><i class="fa fa-plus"></i> Tambah Anggota</a>
    <tr>
        <th>No</th>
        <th>Nama</th>
        <th>Kelas</th>
        <th>Alamat</th>
        <th>No HP</th>
        <th>Tanggal Daftar</th>
        <th>Aksi</th>
    </tr>

    <?php if (!empty($anggota)) { ?>
        <?php $no = 1 + $offset; foreach ($anggota as $row) { ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= htmlspecialchars($row['nama']); ?></td>
            <td><?= htmlspecialchars($row['kelas']); ?></td>
            <td><?= htmlspecialchars($row['alamat']); ?></td>
            <td><?= htmlspecialchars($row['no_hp']); ?></td>
            <td><?= htmlspecialchars($row['tanggal_daftar']); ?></td>
            <td>
                <a href="edit.php?id=<?= $row['id']; ?>">Edit</a> |
                <a href="hapus.php?id=<?= $row['id']; ?>" onclick="return confirm('Hapus?');">Delete</a>
            </td>
        </tr>
        <?php } ?>
    <?php } else { ?>
        <tr>
            <td colspan="7" class="empty">Belum ada data anggota.</td>
        </tr>
    <?php } ?>
</table>


    </div>

</div>

</body>
</html>