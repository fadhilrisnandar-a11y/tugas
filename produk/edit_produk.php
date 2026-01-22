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

// SEARCH
$keyword = isset($_GET['search']) ? mysqli_real_escape_string($koneksi, $_GET['search']) : "";

$error_message = null;

$id_produk = $_GET['id'] ?? null;
if (!$id_produk) {
    header("Location: produk.php");
    exit();
}

// Ambil data produk berdasarkan id
$product = getProductById($koneksi, $id_produk);
if (!$product) {
    header("Location: produk.php");
    exit();
}

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna Koperasi';

if (isset($_POST['submit_edit'])) {
    $nama_produk = $_POST['nama_produk'] ?? '';
    $harga = (int)($_POST['harga'] ?? 0);
    $deskripsi = $_POST['deskripsi'] ?? '';
    $stok = (int)($_POST['stok'] ?? 0);

    if (empty($nama_produk) || $harga <= 0) {
        $error_message = "Nama produk dan harga harus diisi dengan benar.";
    } else {
        $gambar = $product['gambar']; // default gambar lama

        // Jika ada upload gambar baru
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../uploads/produk/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $tmpName = $_FILES['gambar']['tmp_name'];
            $originalName = basename($_FILES['gambar']['name']);
            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $filename = uniqid('produk_') . '.' . $ext;
            $targetFile = $uploadDir . $filename;

            if (move_uploaded_file($tmpName, $targetFile)) {
                // Hapus gambar lama jika ada
                if (!empty($gambar) && file_exists($uploadDir . $gambar)) {
                    unlink($uploadDir . $gambar);
                }
                $gambar = $filename;
            } else {
                $error_message = "Gagal mengupload gambar baru.";
            }
        }

        if (!$error_message) {
            $success = editProductWithImage($koneksi, $id_produk, $nama_produk, $deskripsi, $harga, $stok, $gambar);

            if ($success) {
                header("Location: produk.php?status=success_edit");
                exit();
            } else {
                $error_message = "Gagal memperbarui data produk.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Edit Produk</title>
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



    <div class="content-box">

        <?php if ($error_message): ?>
            <div style="background:#ffe6e6; color:#9f3a38; border:1px solid #d9534f; padding:10px; border-radius:8px; margin-bottom: 15px;">
                <?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <div class="form-tambah-produk">
            <h2>Edit Produk</h2>
            <form action="edit_produk.php?id=<?= htmlspecialchars($id_produk) ?>" method="post" enctype="multipart/form-data">
                <div>
                    <label for="nama_produk">Nama Produk</label>
                    <input type="text" id="nama_produk" name="nama_produk" value="<?= htmlspecialchars($product['nama_produk']) ?>" required>
                </div>

                <div class="form-group-inline">
                    <div>
                        <label for="harga">Harga (Rp)</label>
                        <input type="number" id="harga" name="harga" min="0" value="<?= htmlspecialchars($product['harga']) ?>" required>
                    </div>
                    <div>
                        <label for="stok">Stok</label>
                        <input type="number" id="stok" name="stok" min="0" value="<?= htmlspecialchars($product['stok']) ?>" required>
                    </div>
                </div>

                <div>
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"><?= htmlspecialchars($product['deskripsi']) ?></textarea>
                </div>

                <div>
                    <label for="gambar">Gambar Produk (kosongkan jika tidak ingin mengganti)</label><br />
                    <?php if (!empty($product['gambar'])): ?>
                        <img src="../uploads/produk/<?= htmlspecialchars($product['gambar']) ?>" alt="Gambar Produk" style="max-width:150px; margin-bottom:10px;">
                    <?php endif; ?>
                    <input type="file" id="gambar" name="gambar" accept="image/*">
                </div>

                <button type="submit" name="submit_edit">Simpan Perubahan</button>
                <a href="produk.php" class="cancel-btn">Kembali</a>
            </form>
        </div>

    </div>
</div>

</body>
</html>
