<?php
session_start();
include '../config.php';
include '../functions.php';

if (isset($_POST['register'])) {
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];
    
    // 🔑 Ambil data tambahan
    $kelas = trim($_POST['kelas']);
    $alamat = trim($_POST['alamat']);
    $no_hp = trim($_POST['no_hp']);

    if ($password !== $confirm) {
        echo "<script>alert('Konfirmasi password tidak cocok!');</script>";
    } else {
        // 🔑 Kirim semua data ke fungsi
        $register = registerUser($koneksi, $nama, $username, $password, $kelas, $alamat, $no_hp);

        if ($register === "OK") {
            echo "<script>alert('Registrasi berhasil! Silakan login.'); window.location='login.php';</script>";
        } else {
            echo "<script>alert('$register');</script>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register Koperasi</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa; /* perbaiki typo: backgxund → background */
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .container {
      background: #fff;
      width: 400px;
      border-radius: 15px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      text-align: center;
      padding: 40px 30px;
    }
    .container img {
      width: 120px;
      margin-bottom: 15px;
    }
    h2 {
      font-weight: 700;
      color: #1a1a1a;
      margin-bottom: 25px;
    }
    .input-box {
      margin-bottom: 15px;
    }
    .input-box input {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ccc;
      border-radius: 8px;
      outline: none;
      box-sizing: border-box;
    }
    .btn {
      background-color: #0056d2;
      color: white;
      border: none;
      padding: 12px;
      border-radius: 8px;
      width: 100%;
      cursor: pointer;
      font-weight: bold;
      transition: 0.3s;
    }
    .btn:hover {
      background-color: #003f99;
    }
  </style>
</head>
<body>
  <div class="container">
    <img src="../assets/img/logo.png" alt="Logo Koperasi" />

    <h2>Daftar Akun Baru</h2>

    <form method="POST">
      <div class="input-box">
        <input type="text" name="nama" placeholder="Nama lengkap" required>
      </div>

      <div class="input-box">
        <input type="text" name="username" placeholder="Username" required>
      </div>

      <div class="input-box">
        <input type="password" name="password" placeholder="Password" minlength="6" required>
      </div>

      <div class="input-box">
        <input type="password" name="confirm" placeholder="Konfirmasi Password" minlength="6" required>
      </div>

      <button type="submit" class="btn" name="register">DAFTAR</button>
    </form>

    <p style="margin-top: 15px; font-size: 14px; color: #555;">
      Sudah punya akun?
      <a href="login.php" style="color: #0056d2; font-weight: 600; text-decoration: none;">
          Login
      </a>
    </p>
  </div>
</body>
</html>