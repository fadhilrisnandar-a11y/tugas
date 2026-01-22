<?php
session_start();

// Validasi session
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

// Hanya admin yang boleh mengakses halaman ini
if ($role !== 'admin') {
    header("Location: ../dashboard.php");
    exit();
}

require_once '../config.php';

if (!$koneksi || mysqli_connect_errno()) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';
$user_id = $_SESSION['user_id'];

// Proses Setujui/Tolak dengan validasi dan prepared statement
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        // ID tidak valid
        header("Location: pinjaman-menunggu.php");
        exit();
    }

    $action = $_GET['action'];
    if ($action === 'setujui') {
        $stmt = mysqli_prepare($koneksi, "UPDATE pinjaman SET status = 'disetujui', tanggal_disetujui = NOW() WHERE id_pinjaman = ? AND status = 'menunggu'");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } elseif ($action === 'tolak') {
        $stmt = mysqli_prepare($koneksi, "UPDATE pinjaman SET status = 'ditolak' WHERE id_pinjaman = ? AND status = 'menunggu'");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: pinjaman-menunggu.php");
    exit();
}

// Ambil data pinjaman menunggu
$result = mysqli_query($koneksi, "
    SELECT p.id_pinjaman, p.nominal_pinjaman, p.tanggal_pengajuan, 
           u.username, a.nama AS nama_anggota 
    FROM pinjaman p
    JOIN users u ON p.id_user = u.id
    JOIN anggota a ON u.id = a.id_user
    WHERE p.status = 'menunggu'
    ORDER BY p.tanggal_pengajuan DESC
");

if (!$result) {
    die("Gagal mengambil data pinjaman: " . mysqli_error($koneksi));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjaman Menunggu - Admin</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .pinjaman-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-left: 4px solid #6b5bff;
        }
        .pinjaman-card h4 {
            margin: 0 0 8px 0;
            color: #333;
        }
        .pinjaman-card p {
            margin: 4px 0;
            color: #666;
            font-size: 0.95rem;
        }
        .btn-aksi {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            margin-right: 8px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .btn-setujui {
            background: #28a745;
            color: white;
        }
        .btn-tolak {
            background: #dc3545;
            color: white;
        }
    </style>
</head>
<body class="pinjaman-admin">

<div class="sidebar">
    <div> 
        <h2>Dashboard</h2>
        <div class="menu">
            <a href="../dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="../produk/produk.php"><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="pinjaman-menunggu.php" class="active"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="../riwayat%20transaksi/riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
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
</div>

<div class="main">
    <?php if (mysqli_num_rows($result) == 0): ?>
        <div style="
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin-top: 20px;
            font-size: 1.1rem;
            color: #555;
        ">
            <i class="fa-solid fa-circle-info" style="font-size: 2rem; color:#6b5bff; margin-bottom: 10px;"></i><br>
            <strong>Tidak ada persetujuan peminjaman saat ini</strong>
        </div>
    <?php else: ?>
        <?php while ($p = mysqli_fetch_assoc($result)): ?>
            <div class="pinjaman-card">
                <h4><?= htmlspecialchars($p['nama_anggota'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($p['username'], ENT_QUOTES, 'UTF-8') ?>)</h4>
                <p><strong>Jumlah:</strong> Rp <?= number_format($p['nominal_pinjaman'], 0, ',', '.') ?></p>
                <p><strong>Tanggal Ajukan:</strong> <?= htmlspecialchars($p['tanggal_pengajuan'], ENT_QUOTES, 'UTF-8') ?></p>
                <a href="?action=setujui&id=<?= (int)$p['id_pinjaman'] ?>" class="btn-aksi btn-setujui" 
                   onclick="return confirm('Setujui pinjaman ini?')">
                    <i class="fa-solid fa-check"></i> Setujui
                </a>
                <a href="?action=tolak&id=<?= (int)$p['id_pinjaman'] ?>" class="btn-aksi btn-tolak"
                   onclick="return confirm('Tolak pinjaman ini?')">
                    <i class="fa-solid fa-times"></i> Tolak
                </a>
            </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

</body>
</html>