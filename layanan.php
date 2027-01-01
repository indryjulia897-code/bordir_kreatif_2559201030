<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi)) {
    die("Koneksi database tidak ditemukan.");
}

mysqli_set_charset($koneksi, "utf8mb4");

function aman($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenis_pesan = "";