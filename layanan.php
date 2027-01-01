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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Token keamanan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {

        $id_layanan = trim($_POST['id_layanan'] ?? '');
        $id_kategori = trim($_POST['id_kategori'] ?? '');
        $nama_layanan = trim($_POST['nama_layanan'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $tarif = $_POST['tarif'] ?? '';
        $estimasi = $_POST['estimasi_pengerjaan'] ?? '';
        $status = $_POST['status_layanan'] ?? '';

        if (
            $id_layanan === '' ||
            $id_kategori === '' ||
            $nama_layanan === '' ||
            $tarif === '' ||
            $estimasi === '' ||
            !is_numeric($tarif) ||
            !ctype_digit((string)$estimasi) ||
            !in_array($status, ['Sedia', 'Tidak tersedia'], true)
        ) {
            $pesan = "Mohon isi data layanan dengan benar.";
            $jenis_pesan = "error";

        } else {

            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO tbl_layanan_030
                (id_layanan, id_kategori, nama_layanan, deskripsi,
                tarif, estimasi_pengerjaan, status_layanan)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssssdis",
                $id_layanan,
                $id_kategori,
                $nama_layanan,
                $deskripsi,
                $tarif,
                $estimasi,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Data layanan berhasil ditambahkan.";
                $jenis_pesan = "success";
            } else {
                $pesan = "Gagal menambahkan data layanan. Periksa kembali data yang dimasukkan.";
                $jenis_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
        elseif ($aksi === 'edit') {

        $id_layanan = trim($_POST['id_layanan'] ?? '');
        $id_kategori = trim($_POST['id_kategori'] ?? '');
        $nama_layanan = trim($_POST['nama_layanan'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $tarif = $_POST['tarif'] ?? '';
        $estimasi = $_POST['estimasi_pengerjaan'] ?? '';
        $status = $_POST['status_layanan'] ?? '';

        if (
            $id_layanan === '' ||
            $id_kategori === '' ||
            $nama_layanan === '' ||
            $tarif === '' ||
            $estimasi === '' ||
            !is_numeric($tarif) ||
            !ctype_digit((string)$estimasi) ||
            !in_array($status, ['Sedia', 'Tidak tersedia'], true)
        ) {
            $pesan = "Data layanan belum lengkap atau tidak valid.";
            $jenis_pesan = "error";

        } else {

            $stmt = mysqli_prepare($koneksi,
                "UPDATE tbl_layanan_030
                SET id_kategori = ?,
                    nama_layanan = ?,
                    deskripsi = ?,
                    tarif = ?,
                    estimasi_pengerjaan = ?,
                    status_layanan = ?
                WHERE id_layanan = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssdiss",
                $id_kategori,
                $nama_layanan,
                $deskripsi,
                $tarif,
                $estimasi,
                $status,
                $id_layanan
            );

            if (mysqli_stmt_execute($stmt)) {
                $pesan = "Data layanan berhasil diperbarui.";
                $jenis_pesan = "success";
            } else {
                $pesan = "Gagal memperbarui data layanan.";
                $jenis_pesan = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
        elseif ($aksi === 'hapus') {

        $id_layanan = trim($_POST['id_layanan'] ?? '');

        $stmt = mysqli_prepare($koneksi,
            "DELETE FROM tbl_layanan_030 WHERE id_layanan = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $id_layanan);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data layanan berhasil dihapus.";
            $jenis_pesan = "success";
        } else {
            $pesan = "Layanan tidak dapat dihapus karena masih digunakan pada detail pesanan.";
            $jenis_pesan = "error";
        }

        mysqli_stmt_close($stmt);
    }
}
$data_edit = null;

if (isset($_GET['edit'])) {

    $id_edit = $_GET['edit'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM tbl_layanan_030 WHERE id_layanan = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $id_edit);
    mysqli_stmt_execute($stmt);

    $hasil_edit = mysqli_stmt_get_result($stmt);
    $data_edit = mysqli_fetch_assoc($hasil_edit);

    mysqli_stmt_close($stmt);
}

$query_kategori = mysqli_query($koneksi,
    "SELECT id_kategori, nama_kategori
    FROM tbl_kategori_030
    ORDER BY id_kategori ASC"
);

$query_layanan = mysqli_query($koneksi,
    "SELECT l.*, k.nama_kategori
    FROM tbl_layanan_030 l
    LEFT JOIN tbl_kategori_030 k
    ON l.id_kategori = k.id_kategori
    ORDER BY l.id_layanan ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Layanan | THREAD & CO.</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<header>
    <h1>THREAD & CO.</h1>

    <nav>
        <ul>
            <li><a href="index.php">Home</a></li>
            <li><a href="pelanggan.php">Pelanggan</a></li>
            <li><a href="kategori.php">Kategori</a></li>
            <li><a href="layanan.php">Layanan</a></li>
            <li><a href="pesanan.php">Pesanan</a></li>
            <li><a href="detail_pesanan.php">Detail Pesanan</a></li>
            <li><a href="pembayaran.php">Pembayaran</a></li>
        </ul>
    </nav>
</header>

<main class="layanan-container">

    <h1>DATA LAYANAN</h1>
    <p>Kelola berbagai layanan jahit dan bordir THREAD & CO.</p>

    <?php if ($pesan !== '') : ?>
        <div class="alert <?= aman($jenis_pesan); ?>">
            <?= aman($pesan); ?>
        </div>
    <?php endif; ?>