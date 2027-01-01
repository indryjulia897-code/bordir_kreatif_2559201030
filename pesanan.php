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
                if ($aksi === 'delete') {

            $id_pesanan = trim($_POST['id_pesanan'] ?? '');

            if ($id_pesanan !== '') {

                $stmt = $koneksi->prepare(
                    "DELETE FROM tbl_pesanan_030 WHERE id_pesanan = ?"
                );

                $stmt->bind_param("s", $id_pesanan);
                $stmt->execute();
                $stmt->close();
            }

            header("Location: pesanan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1451) {
            $message = "Pesanan tidak dapat dihapus karena masih digunakan pada tabel lain.";

        } elseif ($e->getCode() == 1062) {
            $message = "ID Pesanan sudah terdaftar!";

        } elseif ($e->getCode() == 1452) {
            $message = "ID Pelanggan tidak ditemukan!";

        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa kembali data pesanan.";
        }
    }
}
if (isset($_GET['edit']) && $_GET['edit'] !== '') {

    $id_edit = trim($_GET['edit']);

    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_pesanan_030 WHERE id_pesanan = ?"
    );

    $stmt->bind_param("s", $id_edit);
    $stmt->execute();

    $result_edit = $stmt->get_result();
    $edit_pesanan = $result_edit->fetch_assoc();

    $stmt->close();

    if (!$edit_pesanan) {
        $message = "Data pesanan tidak ditemukan!";
    }
}

$result_pelanggan = $koneksi->query(
    "SELECT id_pelanggan, nama_pelanggan
    FROM tbl_pelanggan_030
    ORDER BY id_pelanggan ASC"
);

$pelanggan_list = [];

while ($row = $result_pelanggan->fetch_assoc()) {
    $pelanggan_list[] = $row;
}

$result = $koneksi->query(
    "SELECT p.*, pl.nama_pelanggan
    FROM tbl_pesanan_030 p
    LEFT JOIN tbl_pelanggan_030 pl
    ON p.id_pelanggan = pl.id_pelanggan
    ORDER BY p.id_pesanan ASC"
);

$pesan_sukses = [
    '1' => 'Data pesanan berhasil ditambahkan!',
    '2' => 'Data pesanan berhasil diperbarui!',
    '3' => 'Data pesanan berhasil dihapus!'
];

$success = $_GET['success'] ?? '';
?>
