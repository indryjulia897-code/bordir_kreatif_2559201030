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
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid.');
    }

    $aksi = $_POST['aksi'] ?? '';

    $id = trim($_POST['id_pembayaran'] ?? '');

    try {

        if (!in_array($aksi, ['create', 'update', 'delete'], true)) {
            throw new RuntimeException('Aksi tidak valid.');
        }

        if ($id === '' || strlen($id) > 5) {
            throw new RuntimeException('ID pembayaran maksimal 5 karakter.');
        }

        $edit = ($aksi === 'update');

        if ($aksi !== 'delete') {

            $input['id_pembayaran'] = $id;
            $input['id_pesanan'] = trim($_POST['id_pesanan'] ?? '');
            $input['tanggal_pembayaran'] = trim($_POST['tanggal_pembayaran'] ?? '');
            $input['metode_pembayaran'] = trim($_POST['metode_pembayaran'] ?? '');
            $input['jumlah_bayar'] = trim($_POST['jumlah_bayar'] ?? '');
            $input['status_pembayaran'] = trim($_POST['status_pembayaran'] ?? '');

            $tanggal = DateTime::createFromFormat('!Y-m-d', $input['tanggal_pembayaran']);

            if (
                !$tanggal ||
                $tanggal->format('Y-m-d') !== $input['tanggal_pembayaran'] ||
                $input['id_pesanan'] === '' ||
                !in_array($input['metode_pembayaran'], $metode, true) ||
                !in_array($input['status_pembayaran'], $status, true) ||
                !is_numeric($input['jumlah_bayar']) ||
                (float)$input['jumlah_bayar'] < 0
            ) {
                throw new RuntimeException('Lengkapi data pembayaran dengan benar.');
            }

            $jumlah_bayar = (float)$input['jumlah_bayar'];
        }

        if ($aksi === 'create') {

            $stmt = $koneksi->prepare("
                INSERT INTO tbl_pembayaran_030
                (id_pembayaran, id_pesanan, tanggal_pembayaran,
                metode_pembayaran, jumlah_bayar, status_pembayaran)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssssds",
                $id,
                $input['id_pesanan'],
                $input['tanggal_pembayaran'],
                $input['metode_pembayaran'],
                $jumlah_bayar,
                $input['status_pembayaran']
            );

            $stmt->execute();
            $stmt->close();

            header('Location: pembayaran.php?success=1');
            exit();
        }
                if ($aksi === 'update') {

            $stmt = $koneksi->prepare("
                UPDATE tbl_pembayaran_030
                SET
                    id_pesanan = ?,
                    tanggal_pembayaran = ?,
                    metode_pembayaran = ?,
                    jumlah_bayar = ?,
                    status_pembayaran = ?
                WHERE id_pembayaran = ?
            ");

            $stmt->bind_param(
                "sssdss",
                $input['id_pesanan'],
                $input['tanggal_pembayaran'],
                $input['metode_pembayaran'],
                $jumlah_bayar,
                $input['status_pembayaran'],
                $id
            );

            $stmt->execute();
            $stmt->close();

            header('Location: pembayaran.php?success=2');
            exit();
        }
                if ($aksi === 'delete') {

            $stmt = $koneksi->prepare("
                DELETE FROM tbl_pembayaran_030
                WHERE id_pembayaran = ?
            ");

            $stmt->bind_param("s", $id);
            $stmt->execute();
            $stmt->close();

            header('Location: pembayaran.php?success=3');
            exit();
        }

    } catch (Throwable $e) {

        if ($e instanceof mysqli_sql_exception) {

            if ($e->getCode() == 1062) {
                $message = 'ID Pembayaran sudah terdaftar!';
            } elseif ($e->getCode() == 1452) {
                $message = 'Data pesanan tidak ditemukan.';
            } elseif ($e->getCode() == 1451) {
                $message = 'Data pembayaran tidak dapat dihapus karena masih digunakan.';
            } else {
                $message = 'Operasi database gagal: ' . $e->getMessage();
            }

        } else {
            $message = $e->getMessage();
        }
    }
}