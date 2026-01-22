<?php
session_start();
include '../config.php';
include '../functions.php';

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $user = loginUser($koneksi, $username, $password);

   if ($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['nama'] = $user['nama'] ?? $user['username'];
    $_SESSION['role'] = $user['role'];

    header("Location: ../dashboard.php");
    exit();
}else {
        echo "<script>alert('Username atau password salah!');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Koperasi</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa;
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
      position: relative;
      margin-bottom: 15px;
    }
    .input-box input {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ccc;
      border-radius: 8px;
      outline: none;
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
    <img src="../assets/img/logo.png" />
    <h2>Selamat Datang Di Koperasi Sekolah</h2>

    <form method="POST">
      <div class="input-box">
        <input type="text" name="username" placeholder="Username" required>
      </div>
      <div class="input-box">
        <input type="password" name="password" placeholder="Password" required>
      </div>
      <button class="btn" name="login">LOGIN</button>
    </form>

    <p style="margin-top: 15px; font-size: 14px; color: #555;">
      Tidak punya akun? 
      <a href="register.php" style="color: #0056d2; font-weight: 600; text-decoration: none;">
          Daftar
      </a>
    </p>
  </div>
</body>
</html>
