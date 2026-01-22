<?php
session_start();

// Cek login
if (!isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header("Location: auth/login.php");
    exit();
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'user'])) {
    session_destroy();
    header("Location: auth/login.php");
    exit();
}

require_once 'config.php';

// Ambil nama pengguna
$current_nama = $_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna';

// === Ambil data statistik ===
$total_anggota = 0;
$total_simpanan = 0;
$total_produk = 0;

// Total anggota (hanya untuk admin)
if ($role === 'admin') {
    $result_anggota = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM anggota");
    $total_anggota = mysqli_fetch_assoc($result_anggota)['total'];
}

// Total simpanan
if ($role === 'admin') {
    $result_simpanan = mysqli_query($koneksi, "SELECT COALESCE(SUM(nominal), 0) as total FROM simpanan");
} else {
    $user_id = $_SESSION['user_id'];
    $result_simpanan = mysqli_query($koneksi, "SELECT COALESCE(SUM(nominal), 0) as total FROM simpanan WHERE id_user = $user_id");
}
$total_simpanan = mysqli_fetch_assoc($result_simpanan)['total'];

// Total produk (semua user)
$result_produk = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM produk");
$total_produk = mysqli_fetch_assoc($result_produk)['total'];

// === Ambil 3 aktivitas terbaru ===
$aktivitas = [];

// Ambil data simpanan
$stmt_simpanan = mysqli_prepare($koneksi, "
    SELECT 
        'simpanan' as jenis,
        s.nominal,
        s.tanggal_transaksi as tanggal,
        u.username,
        a.nama as nama_anggota
    FROM simpanan s
    JOIN users u ON s.id_user = u.id
    JOIN anggota a ON u.id = a.id_user
    ORDER BY s.tanggal_transaksi DESC
    LIMIT 3
");
if ($stmt_simpanan) {
    mysqli_stmt_execute($stmt_simpanan);
    $result_simpanan = mysqli_stmt_get_result($stmt_simpanan);
    while ($row = mysqli_fetch_assoc($result_simpanan)) {
        $row['aksi'] = 'melakukan simpanan sebesar Rp ' . number_format($row['nominal'], 0, ',', '.');
        $aktivitas[] = $row;
    }
    mysqli_stmt_close($stmt_simpanan);
}

// Ambil data pinjaman
$stmt_pinjaman = mysqli_prepare($koneksi, "
    SELECT 
        'pinjaman' as jenis,
        p.nominal_pinjaman as nominal,
        p.tanggal_pengajuan as tanggal,
        u.username,
        a.nama as nama_anggota
    FROM pinjaman p
    JOIN users u ON p.id_user = u.id
    JOIN anggota a ON u.id = a.id_user
    ORDER BY p.tanggal_pengajuan DESC
    LIMIT 3
");
if ($stmt_pinjaman) {
    mysqli_stmt_execute($stmt_pinjaman);
    $result_pinjaman = mysqli_stmt_get_result($stmt_pinjaman);
    while ($row = mysqli_fetch_assoc($result_pinjaman)) {
        $row['aksi'] = 'mengajukan pinjaman sebesar Rp ' . number_format($row['nominal'], 0, ',', '.');
        $aktivitas[] = $row;
    }
    mysqli_stmt_close($stmt_pinjaman);
}

// Urutkan berdasarkan tanggal (terbaru dulu)
usort($aktivitas, function($a, $b) {
    return strtotime($b['tanggal']) - strtotime($a['tanggal']);
});

// Ambil 3 aktivitas terbaru
$aktivitas_terbaru = array_slice($aktivitas, 0, 3);


$hari_ini = date('j');
$bulan_ini = date('n');
$tahun_ini = date('Y');

$bulan = isset($_GET['m']) ? (int)$_GET['m'] : $bulan_ini;
$tahun = isset($_GET['y']) ? (int)$_GET['y'] : $tahun_ini;

$bulan_sebelum = $bulan - 1;
$tahun_sebelum = $tahun;
if ($bulan_sebelum < 1) {
    $bulan_sebelum = 12;
    $tahun_sebelum--;
}

$bulan_berikut = $bulan + 1;
$tahun_berikut = $tahun;
if ($bulan_berikut > 12) {
    $bulan_berikut = 1;
    $tahun_berikut++;
}

$hari_pertama = date('w', mktime(0, 0, 0, $bulan, 1, $tahun));
$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
$nama_bulan = date('F', mktime(0, 0, 0, $bulan, 1, $tahun));

$tanggal_aktivitas = [];
foreach ($aktivitas_terbaru as $act) {
    if (date('n', strtotime($act['tanggal'])) == $bulan && date('Y', strtotime($act['tanggal'])) == $tahun) {
        $tanggal_aktivitas[] = (int)date('j', strtotime($act['tanggal']));
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Koperasi</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<div class="sidebar">
    <div> 
        <h2>Dashboard</h2>
        <div class="menu">
            <a href="dashboard.php" class="active"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a href="produk/produk.php"><i class="fa-solid fa-box-open"></i> Produk</a>
            <?php if ($role === 'admin'): ?>
            <a href="anggota/anggota.php"><i class="fa-solid fa-users"></i> Anggota</a>
            <?php endif; ?>
            <a href="simpan pinjam/simpan-pinjam.php"><i class="fa-solid fa-wallet"></i> Simpan Pinjam</a>
            <?php if ($role === 'admin'): ?>
            <a href="simpan pinjam/pinjaman-menunggu.php"><i class="fa-solid fa-file-circle-check"></i> Setujui Pinjaman</a>
            <?php endif; ?>
            <a href="riwayat transaksi/riwayat_transaksi.php"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Transaksi</a>
            <!--
            <a href="auth/help.php"><i class="fa-solid fa-circle-question"></i> Bantuan</a>-->
        </div>
    </div>

    <div class="bottom-section">
        <a href="auth/logout.php" class="logout-btn">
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
            <i class="fa-solid fa-magnifying-glass icon"></i>
            <input type="text" placeholder="Search...">
        </div>
    </div>

    <div class="stats">
       
            <!--    
        <div class="card">
            <i class="fa-solid fa-users stat-icon blue"></i>
            <h3>Anggota Aktif</h3>
            <p><?= $total_anggota ?></p>
        </div>-->
        
        <!--
        <div class="card">
            <i class="fa-solid fa-sack-dollar stat-icon green"></i>
            <h3>Total Simpanan</h3>
            <p>Rp <?= number_format($total_simpanan, 0, ',', '.') ?></p>
        </div>-->
        
        
        <div class="card">
            <i class="fa-solid fa-boxes-packing stat-icon purple"></i>
            <h3>Total Produk</h3>
            <p><?= $total_produk ?></p>
        </div>
    </div>

    <div class="content-box">
        <div class="calendar-wrapper">
            <div class="calendar-header">
                <a href="?m=<?= $bulan_sebelum ?>&y=<?= $tahun_sebelum ?>" class="cal-btn">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>
                <h3><?= htmlspecialchars($nama_bulan) ?>, <span class="cal-year"><?= $tahun ?></span></h3>
                <a href="?m=<?= $bulan_berikut ?>&y=<?= $tahun_berikut ?>" class="cal-btn">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            </div>

            <div class="calendar">
                <div>Min</div><div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div>Sab</div>
                <?php
                $counter = 1;
                for ($i = 0; $i < $hari_pertama; $i++) {
                    echo "<div></div>";
                }
                while ($counter <= $jumlah_hari) {
                    $class = '';
                    if ($counter == $hari_ini && $bulan == $bulan_ini && $tahun == $tahun_ini) {
                        $class .= ' today';
                    }
                    if (in_array($counter, $tanggal_aktivitas)) {
                        $class .= ' active';
                    }
                    echo "<div class=\"" . trim($class) . "\">{$counter}</div>";
                    $counter++;
                }
                ?>
            </div>
        </div>
        
        <h3 class="activity-title">Aktivitas Terbaru</h3>
        <?php if (empty($aktivitas_terbaru)): ?>
            <p style="text-align: center; padding: 15px; color: #666;">Belum ada aktivitas.</p>
        <?php else: ?>
            <?php foreach ($aktivitas_terbaru as $act): ?>
            <div class="activity-card">
                <h4><?= htmlspecialchars($act['jenis'] === 'simpanan' ? 'Simpanan Baru' : 'Peminjaman Baru') ?></h4>
                <p class="date"><?= date('d M, Y', strtotime($act['tanggal'])) ?></p>
                <p class="desc"><?= htmlspecialchars($act['nama_anggota']) ?> <?= $act['aksi'] ?></p>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>