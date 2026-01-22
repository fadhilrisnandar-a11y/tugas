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

if ($keyword !== "") {
    $query = "SELECT * FROM produk WHERE nama_produk LIKE '%$keyword%' ORDER BY id_produk DESC LIMIT $limit OFFSET $offset";
    $result = mysqli_query($koneksi, $query);
    $products = mysqli_fetch_all($result, MYSQLI_ASSOC);

    $count = mysqli_query($koneksi, "SELECT COUNT(*) FROM produk WHERE nama_produk LIKE '%$keyword%'");
    $total_products = mysqli_fetch_row($count)[0];
} else {
    $products = getProducts($koneksi, $limit, $offset);
    $total_products = countTotalProducts($koneksi);
}

$total_pages = ceil($total_products / $limit);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Produk</title>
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
        <form method="GET" action="produk.php" class="search-box">
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" name="search" placeholder="Cari produk..." value="<?= htmlspecialchars($keyword) ?>">
        </form>
    </div>

    <!-- 🔑 TOMBOL TAMBAH HANYA UNTUK ADMIN -->
    <?php if ($role === 'admin'): ?>
    <a href="tambah_produk.php" class="add-product-btn">
        <i class="fa fa-plus"></i> Tambah Produk
    </a>
    <?php endif; ?>

    <!-- GRID PRODUK -->
    <div class="product-grid">
        <?php if (empty($products)): ?>
            <p>Tidak ada produk ditemukan.</p>
        <?php else: ?>
            <?php foreach ($products as $p): ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($p['gambar'])): ?>
                            <img src="../uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                        <?php else: ?>
                            <i class="fa-solid fa-box"></i>
                        <?php endif; ?>
                    </div>

                    <h4><?= htmlspecialchars($p['nama_produk']) ?></h4>
<p class="price"><?= format_rupiah($p['harga']) ?></p>
<p class="stok">Stok: <?= (int)$p['stok'] ?></p>

                    <!-- 🔑 AKSI EDIT/HAPUS HANYA UNTUK ADMIN -->
                    <?php if ($role === 'admin'): ?>
                    <div class="product-actions">
                        <a href="edit_produk.php?id=<?= (int)$p['id_produk'] ?>" title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <a href="hapus.php?id=<?= (int)$p['id_produk'] ?>" 
                           onclick="return confirm('Hapus produk ini?');" title="Hapus">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a class="<?= ($i == $page) ? 'active-page' : '' ?>"
               href="produk.php?page=<?= $i ?>&search=<?= urlencode($keyword) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

</div>

</body>
</html>