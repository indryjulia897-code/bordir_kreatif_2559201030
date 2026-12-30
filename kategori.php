<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}

if (!isset($koneksi) || !($koneksi instanceof mysqli)) {
    die("Koneksi database tidak ditemukan.");
}

$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_kategori = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        die("Permintaan tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {

        // TAMBAH DATA
        if ($aksi === 'create') {

            $id_kategori = trim($_POST['id_kategori'] ?? '');
            $nama_kategori = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if (
                $id_kategori === '' ||
                $nama_kategori === '' ||
                $deskripsi === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_kategori) > 5 ||
                mb_strlen($nama_kategori) > 100
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {

                $cek = $koneksi->prepare(
                    "SELECT id_kategori
                     FROM tbl_kategori_030
                     WHERE id_kategori = ?"
                );

                $cek->bind_param("s", $id_kategori);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Kategori sudah terdaftar!";
                } else {

                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_kategori_030
                        (id_kategori, nama_kategori, deskripsi)
                        VALUES (?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "sss",
                        $id_kategori,
                        $nama_kategori,
                        $deskripsi
                    );

                    $stmt->execute();
                    $stmt->close();

                    header("Location: kategori.php?success=1");
                    exit();
                }

                $cek->close();
            }
        }
                // UPDATE DATA
        if ($aksi === 'update') {

            $id_kategori = trim($_POST['id_kategori'] ?? '');
            $nama_kategori = trim($_POST['nama_kategori'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');

            if (
                $id_kategori === '' ||
                $nama_kategori === '' ||
                $deskripsi === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_kategori) > 5 ||
                mb_strlen($nama_kategori) > 100
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_kategori_030
                     SET nama_kategori = ?,
                         deskripsi = ?
                     WHERE id_kategori = ?"
                );

                $stmt->bind_param(
                    "sss",
                    $nama_kategori,
                    $deskripsi,
                    $id_kategori
                );

                $stmt->execute();
                $stmt->close();

                header("Location: kategori.php?success=2");
                exit();
            }
        }
                // HAPUS DATA
        if ($aksi === 'delete') {

            $id_kategori = trim($_POST['id_kategori'] ?? '');

            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_kategori_030
                 WHERE id_kategori = ?"
            );

            $stmt->bind_param("s", $id_kategori);
            $stmt->execute();
            $stmt->close();

            header("Location: kategori.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1451) {
            $message = "Kategori tidak dapat dihapus karena masih digunakan pada data layanan.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Kategori sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa kembali data.";
        }
    }
}
// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $id_kategori = trim($_GET['edit']);

    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_kategori_030
         WHERE id_kategori = ?"
    );

    $stmt->bind_param("s", $id_kategori);
    $stmt->execute();

    $result_edit = $stmt->get_result();
    $edit_kategori = $result_edit->fetch_assoc();

    $stmt->close();

    if (!$edit_kategori) {
        $message = "Data kategori tidak ditemukan!";
    }
}

$result = $koneksi->query(
    "SELECT id_kategori, nama_kategori, deskripsi
     FROM tbl_kategori_030
     ORDER BY id_kategori ASC"
);

$pesan_sukses = [
    '1' => 'Data kategori berhasil ditambahkan!',
    '2' => 'Data kategori berhasil diperbarui!',
    '3' => 'Data kategori berhasil dihapus!'
];

$success = $_GET['success'] ?? '';
?>
