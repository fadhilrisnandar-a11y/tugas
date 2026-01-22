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

if ($_POST) {
    $nominal = (int)$_POST['nominal'];
    $user_id = $_SESSION['user_id'];

    if ($nominal < 10000) {
        $_SESSION['flash_message'] = ['type' => 'error', 'text' => 'Minimal pinjaman Rp10.000'];
        header("Location: ajukan_pinjaman.php");
        exit();
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO pinjaman (id_user, nominal_pinjaman, tanggal_pengajuan, status) VALUES (?, ?, NOW(), 'menunggu')");
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $nominal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['flash_message'] = ['type' => 'success', 'text' => 'Pengajuan pinjaman berhasil! Menunggu persetujuan admin.'];
    header("Location: simpan-pinjam.php");
    exit();
}

$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Pinjaman - Koperasi Sekolah</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 0 15px rgba(0,0,0,0.08);
            max-width: 500px;
            margin: 0 auto;
            margin-top: 20px;
        }
        .form-container h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #444;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .form-actions button,
        .form-actions a {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
        }
        .form-actions button {
            background: #dc3545;
            color: white;
        }
        .form-actions a {
            background: #6c757d;
            color: white;
        }
        .alert {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            text-align: center;
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body class="form-page">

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
    <?php if (!empty($_SESSION['flash_message'])): ?>
        <?php
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        ?>
        <div class="alert"><?= htmlspecialchars($msg['text'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="form-container">
        <h2>Ajukan Pinjaman</h2>
        <form method="POST">
            <div class="form-group">
                <label>Jumlah Pinjaman</label>
                <input type="number" name="nominal" required min="10000" placeholder="Minimal Rp 10.000">
            </div>

            <div class="form-actions">
                <button type="submit">Ajukan Pinjaman</button>
                <a href="simpan-pinjam.php">Batal</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>