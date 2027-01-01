<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}

if (!isset($koneksi) && isset($mysqli)) {
    $koneksi = $mysqli;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}

$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_pesanan = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        if ($aksi === 'create') {

            $id_pesanan = trim($_POST['id_pesanan'] ?? '');
            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');
            $tanggal_pesanan = trim($_POST['tanggal_pesanan'] ?? '');
            $tanggal_deadline = trim($_POST['tanggal_deadline'] ?? '');
            $tanggal_pengambilan = trim($_POST['tanggal_pengambilan'] ?? '');
            $jenis_bahan = trim($_POST['jenis_bahan'] ?? '');
            $catatan_pesanan = trim($_POST['catatan_pesanan'] ?? '');
            $status_pesanan = trim($_POST['status_pesanan'] ?? '');

            if (
                $id_pesanan === '' ||
                $id_pelanggan === '' ||
                $tanggal_pesanan === '' ||
                $tanggal_deadline === '' ||
                $jenis_bahan === '' ||
                $status_pesanan === ''
            ) {
                $message = "Field wajib harus diisi!";

            } elseif (strlen($id_pesanan) > 5 || strlen($id_pelanggan) > 5) {
                $message = "ID melebihi batas kolom!";

            } elseif (
                !in_array($status_pesanan, ['Menunggu', 'Diproses', 'Selesai', 'Diambil'], true)
            ) {
                $message = "Status pesanan tidak valid!";

            } elseif ($tanggal_deadline < $tanggal_pesanan) {
                $message = "Tanggal deadline tidak boleh sebelum tanggal pesanan!";

            } else {

                $cek = $koneksi->prepare(
                    "SELECT id_pesanan FROM tbl_pesanan_030 WHERE id_pesanan = ?"
                );

                $cek->bind_param("s", $id_pesanan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {

                    $message = "ID Pesanan sudah terdaftar!";
                    $cek->close();

                } else {

                    $cek->close();

                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pesanan_030
                        (id_pesanan, id_pelanggan, tanggal_pesanan,
                        tanggal_deadline, tanggal_pengambilan,
                        jenis_bahan, catatan_pesanan, status_pesanan)
                        VALUES (?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssssssss",
                        $id_pesanan,
                        $id_pelanggan,
                        $tanggal_pesanan,
                        $tanggal_deadline,
                        $tanggal_pengambilan,
                        $jenis_bahan,
                        $catatan_pesanan,
                        $status_pesanan
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: pesanan.php?success=1");
                    exit();
                }
            }
        }
                if ($aksi === 'update') {

            $id_pesanan = trim($_POST['id_pesanan'] ?? '');
            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');
            $tanggal_pesanan = trim($_POST['tanggal_pesanan'] ?? '');
            $tanggal_deadline = trim($_POST['tanggal_deadline'] ?? '');
            $tanggal_pengambilan = trim($_POST['tanggal_pengambilan'] ?? '');
            $jenis_bahan = trim($_POST['jenis_bahan'] ?? '');
            $catatan_pesanan = trim($_POST['catatan_pesanan'] ?? '');
            $status_pesanan = trim($_POST['status_pesanan'] ?? '');

            if (
                $id_pesanan === '' ||
                $id_pelanggan === '' ||
                $tanggal_pesanan === '' ||
                $tanggal_deadline === '' ||
                $jenis_bahan === '' ||
                $status_pesanan === ''
            ) {
                $message = "Field wajib harus diisi!";

            } elseif (
                !in_array($status_pesanan, ['Menunggu', 'Diproses', 'Selesai', 'Diambil'], true)
            ) {
                $message = "Status pesanan tidak valid!";

            } elseif ($tanggal_deadline < $tanggal_pesanan) {
                $message = "Tanggal deadline tidak boleh sebelum tanggal pesanan!";

            } else {

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_pesanan_030 SET
                    id_pelanggan = ?,
                    tanggal_pesanan = ?,
                    tanggal_deadline = ?,
                    tanggal_pengambilan = NULLIF(?, ''),
                    jenis_bahan = ?,
                    catatan_pesanan = ?,
                    status_pesanan = ?
                    WHERE id_pesanan = ?"
                );

                $stmt->bind_param(
                    "ssssssss",
                    $id_pelanggan,
                    $tanggal_pesanan,
                    $tanggal_deadline,
                    $tanggal_pengambilan,
                    $jenis_bahan,
                    $catatan_pesanan,
                    $status_pesanan,
                    $id_pesanan
                );

                $stmt->execute();
                $stmt->close();

                header("Location: pesanan.php?success=2");
                exit();
            }
        }