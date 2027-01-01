<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once 'koneksi.php';

$koneksi->set_charset('utf8mb4');

function aman($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp($v) {
    return 'Rp ' . number_format((float)$v, 0, ',', '.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

$input = [
    'id_pembayaran' => '',
    'id_pesanan' => '',
    'tanggal_pembayaran' => '',
    'metode_pembayaran' => '',
    'jumlah_bayar' => '',
    'status_pembayaran' => ''
];

$edit = false;

$metode = ['Tunai', 'Transfer', 'QRIS'];
$status = ['Lunas', 'Belum Lunas'];