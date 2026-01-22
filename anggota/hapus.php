<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config.php';
require_once '../functions.php';

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    deleteAnggota($koneksi, $id);
}

header("Location: anggota.php?delete=success");
exit();
