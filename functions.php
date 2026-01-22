<?php
// Catatan: Fungsi ini berasumsi session_start() sudah dipanggil di file yang memanggilnya (misalnya auth/login.php).

function loginUser($koneksi, $username, $password) {
    // Ambil SEMUA kolom yang dibutuhkan, termasuk 'role'
    $stmt = mysqli_prepare($koneksi, "SELECT id, username, nama, password, role FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    
    mysqli_stmt_close($stmt);

    if ($user && password_verify($password, $user['password'])) {
        // Kembalikan DATA USER, bukan string "OK"
        return $user;
    }

    return false;
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}


// functions.php
function registerUser($koneksi, $nama, $username, $password, $kelas, $alamat, $no_hp) {
    // Escape input
    $nama = mysqli_real_escape_string($koneksi, $nama);
    $username = mysqli_real_escape_string($koneksi, $username);
    $kelas = mysqli_real_escape_string($koneksi, $kelas);
    $alamat = mysqli_real_escape_string($koneksi, $alamat);
    $no_hp = mysqli_real_escape_string($koneksi, $no_hp);

    // Cek username
    $check = mysqli_query($koneksi, "SELECT * FROM users WHERE username = '$username'");
    if (mysqli_num_rows($check) > 0) {
        return "Username sudah terdaftar!";
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Mulai transaksi (opsional tapi disarankan)
    mysqli_autocommit($koneksi, FALSE);

    // 1. Simpan ke tabel `users`
    $query_user = "INSERT INTO users (nama, username, password, role) 
                   VALUES ('$nama', '$username', '$password_hash', 'user')";
    
    if (!mysqli_query($koneksi, $query_user)) {
        mysqli_rollback($koneksi);
        return "Gagal menyimpan akun.";
    }

   
    $user_id = mysqli_insert_id($koneksi);

    $query_anggota = "INSERT INTO anggota (id_user, nama, kelas, alamat, no_hp, tanggal_daftar) 
                      VALUES ($user_id, '$nama', '$kelas', '$alamat', '$no_hp', NOW())";
    
    if (!mysqli_query($koneksi, $query_anggota)) {
        mysqli_rollback($koneksi);
        return "Gagal menyimpan data anggota.";
    }

    // Commit transaksi
    mysqli_commit($koneksi);
    mysqli_autocommit($koneksi, TRUE);

    return "OK";
}

function getProducts($koneksi, $limit = null, $offset = null) {
    if ($limit !== null) $limit = (int)$limit;
    if ($offset !== null) $offset = (int)$offset;

    $query = "SELECT * FROM produk ORDER BY id_produk DESC";

    if ($limit !== null && $offset !== null) {
        $query .= " LIMIT $limit OFFSET $offset";
    }

    $result = mysqli_query($koneksi, $query);

    if (!$result) {
        die("Query error: " . mysqli_error($koneksi));
    }

    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    return $products;
}



function countTotalProducts($koneksi) {
    $result = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM produk");
    $row = mysqli_fetch_assoc($result);
    return (int)$row['total'];
}


function addProduct($koneksi, $nama_produk, $deskripsi, $harga, $stok, $gambar, $kategori) {
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO produk (nama_produk, deskripsi, harga, stok, gambar, kategori, tanggal_input) 
         VALUES (?, ?, ?, ?, ?, ?, NOW())"
    );

   mysqli_stmt_bind_param($stmt, "sssiss", $nama_produk, $deskripsi, $harga, $stok, $gambar, $kategori);
    $execute = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $execute;
}


function getProductById($koneksi, $id_produk) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $product;
}

function editProductWithImage($koneksi, $id_produk, $nama_produk, $deskripsi, $harga, $stok, $gambar) {
    $stmt = mysqli_prepare($koneksi,
        "UPDATE produk SET nama_produk = ?, deskripsi = ?, harga = ?, stok = ?, gambar = ? WHERE id_produk = ?"
    );
    mysqli_stmt_bind_param($stmt, "ssissi", $nama_produk, $deskripsi, $harga, $stok, $gambar, $id_produk);
    $success = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $success;
}






function deleteProduct($koneksi, $id_produk) {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM produk WHERE id_produk = ?");
    if (!$stmt) return false;

    mysqli_stmt_bind_param($stmt, "i", $id_produk);
    $execute = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $execute;
}

function format_rupiah($angka){ return "Rp " . number_format($angka, 0, ',', '.'); }

function uploadGambar() {
    if (!isset($_FILES['gambar']) || $_FILES['gambar']['error'] !== 0) {
        return null; 
    }

    $folder = "../uploads/"; 
    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $namaFile = time() . "_" . basename($_FILES['gambar']['name']);
    $path = $folder . $namaFile;

    if (move_uploaded_file($_FILES['gambar']['tmp_name'], $path)) {
        return $namaFile;
    }

    return null;
}

function getAnggota($koneksi, $limit, $offset) {
    $limit = intval($limit);
    $offset = intval($offset);

    $sql = "SELECT * FROM anggota 
            ORDER BY id DESC 
            LIMIT $limit OFFSET $offset";

    $result = mysqli_query($koneksi, $sql);

    $data = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
    }

    return $data;
}


function countTotalAnggota($koneksi) {
    $sql = "SELECT COUNT(*) FROM anggota";
    $result = mysqli_query($koneksi, $sql);

    if (!$result) {
        return 0;
    }

    return mysqli_fetch_row($result)[0];
}

function addAnggota($koneksi, $nama, $kelas, $nohp, $alamat) {
    $nama = mysqli_real_escape_string($koneksi, $nama);
    $kelas = mysqli_real_escape_string($koneksi, $kelas);
    $nohp = mysqli_real_escape_string($koneksi, $nohp);
    $alamat = mysqli_real_escape_string($koneksi, $alamat);

    $sql = "INSERT INTO anggota (nama, kelas, alamat, no_hp, tanggal_daftar)
            VALUES ('$nama', '$kelas', '$alamat', '$nohp', NOW())";

    return mysqli_query($koneksi, $sql);
}

function getSingleAnggota($koneksi, $id) {
    $id = intval($id);
    $sql = "SELECT * FROM anggota WHERE id = $id LIMIT 1";
    $result = mysqli_query($koneksi, $sql);

    return mysqli_fetch_assoc($result);
}

// UPDATE (EDIT DATA)
function updateAnggota($koneksi, $id, $nama, $kelas, $nohp, $alamat) {
    $id = intval($id);

    $nama = mysqli_real_escape_string($koneksi, $nama);
    $kelas = mysqli_real_escape_string($koneksi, $kelas);
    $nohp = mysqli_real_escape_string($koneksi, $nohp);
    $alamat = mysqli_real_escape_string($koneksi, $alamat);

    $sql = "UPDATE anggota SET 
            nama = '$nama',
            kelas = '$kelas',
            no_hp = '$nohp',
            alamat = '$alamat'
            WHERE id = $id";

    return mysqli_query($koneksi, $sql);
}


// DELETE (HAPUS DATA)
function deleteAnggota($koneksi, $id) {
    $id = intval($id);
    $sql = "DELETE FROM anggota WHERE id = $id";
    return mysqli_query($koneksi, $sql);
}


