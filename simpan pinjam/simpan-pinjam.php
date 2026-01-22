<?php
session_start();

if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || !isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'user'], true)) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config.php';

if (!$koneksi || mysqli_connect_errno()) {
    die("Koneksi database gagal.");
}

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';
$user_id = $_SESSION['user_id'];

$anggota_data = ['nama' => $current_nama, 'alamat' => '-', 'no_hp' => '-'];
$stmt_anggota = mysqli_prepare($koneksi, "SELECT nama, alamat, no_hp FROM anggota WHERE id_user = ?");
if ($stmt_anggota) {
    mysqli_stmt_bind_param($stmt_anggota, "i", $user_id);
    mysqli_stmt_execute($stmt_anggota);
    $result_anggota = mysqli_stmt_get_result($stmt_anggota);
    if ($row = mysqli_fetch_assoc($result_anggota)) {
        $anggota_data = $row;
    }
    mysqli_stmt_close($stmt_anggota);
}

// Total simpanan
$total_simpanan = 0;
$stmt_simpanan = mysqli_prepare($koneksi, "SELECT COALESCE(SUM(nominal), 0) as total FROM simpanan WHERE id_user = ?");
if ($stmt_simpanan) {
    mysqli_stmt_bind_param($stmt_simpanan, "i", $user_id);
    mysqli_stmt_execute($stmt_simpanan);
    $result_simpanan = mysqli_stmt_get_result($stmt_simpanan);
    if ($row = mysqli_fetch_assoc($result_simpanan)) {
        $total_simpanan = (float)$row['total'];
    }
    mysqli_stmt_close($stmt_simpanan);
}

// Total pinjaman (disetujui)
$total_pinjaman = 0;
$stmt_pinjaman = mysqli_prepare($koneksi, "SELECT COALESCE(SUM(nominal_pinjaman), 0) as total FROM pinjaman WHERE id_user = ? AND status = 'disetujui'");
if ($stmt_pinjaman) {
    mysqli_stmt_bind_param($stmt_pinjaman, "i", $user_id);
    mysqli_stmt_execute($stmt_pinjaman);
    $result_pinjaman = mysqli_stmt_get_result($stmt_pinjaman);
    if ($row = mysqli_fetch_assoc($result_pinjaman)) {
        $total_pinjaman = (float)$row['total'];
    }
    mysqli_stmt_close($stmt_pinjaman);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simpan Pinjam - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .alert {
            padding: 12px;
            margin: 20px 0;
            border-radius: 6px;
            text-align: center;
            font-weight: 500;
        }
        .alert.success { background: #d4edda; color: #155724; }
        .alert.error { background: #f8d7da; color: #721c24; }
        .alert.info { background: #d1ecf1; color: #0c5460; }
        .action-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 6px 12px;
            background: #28a745;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 500;
        }
    </style>
</head>
<body class="simpan-pinjam">

<div class="sidebar">
    <div> 
        <h2>Dashboard</h2>
        <div class="menu">
            <a href="../dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="../produk/produk.php"><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="simpan-pinjam.php" class="active"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="../riwayat%20transaksi/riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
        </div>
    </div>

    <div class="bottom-section">
        <a href="../auth/logout.php" class="logout-btn">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
        </a>
        <div class="profile-info">
            <i class="fa-solid fa-circle-user"></i>
            <div class="profile-text">
                <h4><?= htmlspecialchars($current_nama, ENT_QUOTES, 'UTF-8') ?></h4>
                <p><?= ucfirst(htmlspecialchars($role, ENT_QUOTES, 'UTF-8')) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="main">
    <div style="margin: 20px 0;">
        <a href="setor_simpanan.php" style="background:#28a745; color:white; padding:8px 15px; border-radius:6px; text-decoration:none; margin-right:10px;">
            💰 Setor Simpanan
        </a>
        <a href="ajukan_pinjaman.php" style="background:#dc3545; color:white; padding:8px 15px; border-radius:6px; text-decoration:none;">
            📝 Ajukan Pinjaman
        </a>
    </div>

    <div class="main-content">
        <div class="left-column">
            <div class="balance-card">
                <div class="icon-placeholder">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div class="content">
                    <h3>Simpanan</h3>
                    <div class="amount">Rp <?= number_format($total_simpanan, 0, ',', '.') ?></div>
                </div>
            </div>

            <div class="balance-card">
                <div class="icon-placeholder">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
                <div class="content">
                    <h3>Pinjaman</h3>
                    <div class="amount">Rp <?= number_format($total_pinjaman, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <div class="right-column">
            <div class="profile-card">
                <div class="profile-icon">
                    <i class="fa-solid fa-user"></i>
                </div>
                <h4><?= htmlspecialchars($anggota_data['nama'], ENT_QUOTES, 'UTF-8') ?></h4>
                <p><strong>Alamat:</strong> <?= htmlspecialchars($anggota_data['alamat']) ?></p>
                <p><strong>No HP:</strong> <?= htmlspecialchars($anggota_data['no_hp']) ?></p>
                <a href="../auth/logout.php" class="logout-btn-small">Keluar</a>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGE (sekali tampil) -->
    <?php if (!empty($_SESSION['flash_message'])): ?>
        <?php
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']); // HAPUS SETELAH DITAMPILKAN
        ?>
        <div class="alert <?= $msg['type'] ?>"><?= htmlspecialchars($msg['text'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <!-- Pinjaman Aktif -->
    <?php
   $pinjaman_aktif = mysqli_query($koneksi, "
    SELECT 
        id_pinjaman, 
        nominal_pinjaman,
        COALESCE(sisa_pinjaman, nominal_pinjaman) as sisa_pinjaman
    FROM pinjaman 
    WHERE id_user = $user_id AND status = 'disetujui'
");
    if (mysqli_num_rows($pinjaman_aktif) > 0):
    ?>
    <div class="alert info">
        <h4>Anda punya pinjaman aktif!</h4>
        <?php while ($p = mysqli_fetch_assoc($pinjaman_aktif)): ?>
            <p>Pinjaman: Rp <?= number_format($p['nominal_pinjaman'], 0, ',', '.') ?></p>
            <a href="bayar-pinjaman.php?id=<?= (int)$p['id_pinjaman'] ?>" class="action-btn"
               onclick="return confirm('Bayar pinjaman ini dari saldo simpanan?')">
                💳 Bayar dari Simpanan
            </a>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>