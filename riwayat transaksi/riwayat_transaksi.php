<?php
session_start();

// Cek login
if (!isset($_SESSION['username']) || !isset($_SESSION['role']) || !isset($_SESSION['user_id'])) {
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

$user_id = $_SESSION['user_id'];

// === Hitung total simpanan ===
$total_simpanan = 0;
$stmt_simpanan = mysqli_prepare($koneksi, "
    SELECT COALESCE(SUM(nominal), 0) as total 
    FROM riwayat_transaksi 
    WHERE id_user = ? AND jenis_transaksi = 'simpanan'
");
if ($stmt_simpanan) {
    mysqli_stmt_bind_param($stmt_simpanan, "i", $user_id);
    mysqli_stmt_execute($stmt_simpanan);
    $result_simpanan = mysqli_stmt_get_result($stmt_simpanan);
    $row_simpanan = mysqli_fetch_assoc($result_simpanan);
    $total_simpanan = (float)($row_simpanan['total'] ?? 0);
    mysqli_stmt_close($stmt_simpanan);
}

// === Hitung total pinjaman (HANYA yang disetujui) ===
$total_pinjaman = 0;
$stmt_pinjaman = mysqli_prepare($koneksi, "
    SELECT COALESCE(SUM(r.nominal), 0) as total 
    FROM riwayat_transaksi r
    JOIN pinjaman p ON r.id_user = p.id_user 
                     AND r.nominal = p.nominal_pinjaman
                     AND r.tanggal_transaksi = p.tanggal_pengajuan
    WHERE r.id_user = ? 
      AND r.jenis_transaksi = 'pinjaman'
      AND p.status = 'disetujui'
");
if ($stmt_pinjaman) {
    mysqli_stmt_bind_param($stmt_pinjaman, "i", $user_id);
    mysqli_stmt_execute($stmt_pinjaman);
    $result_pinjaman = mysqli_stmt_get_result($stmt_pinjaman);
    $row_pinjaman = mysqli_fetch_assoc($result_pinjaman);
    $total_pinjaman = (float)($row_pinjaman['total'] ?? 0);
    mysqli_stmt_close($stmt_pinjaman);
}

// === AMBIL DATA RIWAYAT (INI YANG KURANG!) ===
$riwayat = [];
$stmt_riwayat = mysqli_prepare($koneksi, "
    SELECT * FROM riwayat_transaksi 
    WHERE id_user = ? 
    ORDER BY tanggal_transaksi DESC
");
if ($stmt_riwayat) {
    mysqli_stmt_bind_param($stmt_riwayat, "i", $user_id);
    mysqli_stmt_execute($stmt_riwayat);
    $result_riwayat = mysqli_stmt_get_result($stmt_riwayat);
    while ($row = mysqli_fetch_assoc($result_riwayat)) {
        $riwayat[] = $row;
    }
    mysqli_stmt_close($stmt_riwayat);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* CSS SAMA SEPERTI SEBELUMNYA */
        .summary-boxes {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .summary-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            min-width: 280px;
            flex: 1;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .summary-card.green {
            border-left: 4px solid #28a745;
        }

        .summary-card.gray {
            border-left: 4px solid #6c757d;
        }

        .summary-icon {
            font-size: 2rem;
            color: #6b5bff;
        }

        .summary-content h3 {
            font-size: 1rem;
            color: #333;
            margin: 0 0 5px 0;
        }

        .summary-content .amount {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0056d2;
        }

        .summary-content .date {
            font-size: 0.8rem;
            color: #666;
        }

        .transaction-table {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .table-header {
            display: grid;
            grid-template-columns: 1fr 2fr 2fr 1fr;
            padding: 10px 15px;
            background: #f8f9fa;
            font-weight: 600;
            color: #444;
            border-bottom: 2px solid #ddd;
        }

        .table-row {
            display: grid;
            grid-template-columns: 1fr 2fr 2fr 1fr;
            padding: 15px;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .table-row:hover {
            background: #f6f8ff;
        }

        .table-cell {
            padding: 0 5px;
        }

        .status-success {
            color: #28a745;
            font-weight: 600;
        }

        .status-gagal {
            color: #dc3545;
            font-weight: 600;
        }

        .status-menunggu {
            color: #6c757d;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .summary-boxes {
                flex-direction: column;
            }
            .table-header,
            .table-row {
                grid-template-columns: 1fr 1fr 1fr 1fr;
            }
        }
    </style>
</head>
<body class="riwayat-transaksi">

<div class="sidebar">
    <div> 
        <h2>Dashboard</h2>
        <div class="menu">
            <a href="../dashboard.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="../produk/produk.php"><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="../anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="../simpan pinjam/simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="../simpan pinjam/pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="riwayat_transaksi.php" class="active"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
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
                <h4><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna') ?></h4>
                <p><?= ucfirst(htmlspecialchars($role)) ?></p>
            </div>
        </div>
    </div>
</div>

<div class="main">
    <div class="header">
        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" placeholder="Search...">
        </div>
    </div>

    <!-- Kotak Total -->
    <h2 class="section-title">Ringkasan Transaksi</h2>
    <div class="summary-boxes">
        <div class="summary-card green">
            <div class="summary-icon">
                <i class="fa-solid fa-wallet"></i>
            </div>
            <div class="summary-content">
                <h3>Total Simpanan</h3>
                <div class="amount">Rp <?= number_format($total_simpanan, 0, ',', '.') ?></div>
                <div class="date"><?= date('d-M-Y') ?></div>
            </div>
        </div>

        <div class="summary-card gray">
            <div class="summary-icon">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div class="summary-content">
                <h3>Total Pinjaman</h3>
                <div class="amount">Rp <?= number_format($total_pinjaman, 0, ',', '.') ?></div>
                <div class="date"> <?= date('d-M-Y') ?></div>
            </div>
        </div>
    </div>

    <h2 class="section-title">Riwayat Transaksi</h2>
    <div class="transaction-table">
        <div class="table-header">
            <div>ID</div>
            <div>Tanggal</div>
            <div>Jumlah</div>
            <div>Status</div>
        </div>

        <?php if (empty($riwayat)): ?>
            <div class="table-row">
                <div class="table-cell" colspan="4" style="text-align: center; padding: 20px;">
                    Belum ada riwayat transaksi.
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($riwayat as $trans): ?>
            <div class="table-row">
                <div class="table-cell">#<?= $trans['id_riwayat'] ?></div>
                <div class="table-cell"><?= date('M d, Y', strtotime($trans['tanggal_transaksi'])) ?></div>
                <div class="table-cell">Rp <?= number_format($trans['nominal'], 0, ',', '.') ?></div>
                <div class="table-cell">
                    <?php
                    $status_class = '';
                    $status_text = $trans['keterangan'];

                    if ($trans['keterangan'] === 'Success') {
                        $status_class = 'status-success';
                    } elseif ($trans['keterangan'] === 'Ditolak') {
                        $status_class = 'status-gagal';
                    } else {
                        $status_class = 'status-menunggu';
                    }
                    ?>
                    <span class="<?= $status_class ?>"><?= $status_text ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>