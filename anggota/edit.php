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

// Ambil ID anggota
$id = $_GET['id'] ?? 0;
$data = getSingleAnggota($koneksi, $id);

if (!$data) {
    echo "Data anggota tidak ditemukan.";
    exit();
}

// Jika form di-submit untuk update
if (isset($_POST['update_anggota'])) {

    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $kelas    = mysqli_real_escape_string($koneksi, $_POST['kelas']);
    $alamat   = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $no_hp    = mysqli_real_escape_string($koneksi, $_POST['no_hp']);

    $sql = "
        UPDATE anggota SET
            nama='$nama',
            kelas='$kelas',
            alamat='$alamat',
            no_hp='$no_hp'
        WHERE id=$id
    ";

    if (mysqli_query($koneksi, $sql)) {
        header("Location: anggota.php?update=1");
        exit();
    } else {
        echo "Gagal update: " . mysqli_error($koneksi);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Edit Anggota</title>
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

    <h2 class="content-title">Edit Anggota</h2>

    <div class="form-tambah-produk">
        <form action="" method="POST">

            <div>
                <label>Nama Anggota</label>
                <input type="text" name="nama" value="<?= $data['nama'] ?>" required>
            </div>

            <div>
                <label>Kelas</label>
                <select name="kelas" required>
                    <option value="">-- Pilih Kelas --</option>

                    <?php
                    $kelas_list = [
                        "X RPL", "XI RPL", "XII RPL",
                        "X TKJ", "XI TKJ", "XII TKJ",
                        "X MM", "XI MM", "XII MM"
                    ];

                    foreach ($kelas_list as $k) {
                        $selected = ($data['kelas'] == $k) ? "selected" : "";
                        echo "<option value='$k' $selected>$k</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <label>Alamat</label>
                <textarea name="alamat" rows="3" required><?= $data['alamat'] ?></textarea>
            </div>

            <div>
                <label>No HP</label>
                <input type="text" name="no_hp" value="<?= $data['no_hp'] ?>" required>
            </div>

            <button type="submit" name="update_anggota">Update Data</button>
            <a href="anggota.php" class="btn-kembali">Kembali</a>

        </form>
    </div>

</div>

</body>
</html>
