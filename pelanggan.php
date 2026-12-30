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
$edit_pelanggan = null;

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

            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');
            $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');

            if (
                $id_pelanggan === '' ||
                $nama_pelanggan === '' ||
                $no_hp === '' ||
                $alamat === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_pelanggan) > 5 ||
                mb_strlen($nama_pelanggan) > 20 ||
                strlen($no_hp) > 13 ||
                mb_strlen($alamat) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {

                $cek = $koneksi->prepare(
                    "SELECT id_pelanggan
                     FROM tbl_pelanggan_030
                     WHERE id_pelanggan = ?"
                );

                $cek->bind_param("s", $id_pelanggan);
                $cek->execute();
                $cek->store_result();

                if ($cek->num_rows > 0) {
                    $message = "ID Pelanggan sudah terdaftar!";
                } else {

                    $stmt = $koneksi->prepare(
                        "INSERT INTO tbl_pelanggan_030
                        (id_pelanggan, nama_pelanggan, no_hp, alamat)
                        VALUES (?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssss",
                        $id_pelanggan,
                        $nama_pelanggan,
                        $no_hp,
                        $alamat
                    );

                    $stmt->execute();
                    $stmt->close();
                    $cek->close();

                    header("Location: pelanggan.php?success=1");
                    exit();
                }

                $cek->close();
            }
        }

        // UPDATE DATA
        if ($aksi === 'update') {

            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');
            $nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
            $no_hp = trim($_POST['no_hp'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');

            if (
                $id_pelanggan === '' ||
                $nama_pelanggan === '' ||
                $no_hp === '' ||
                $alamat === ''
            ) {
                $message = "Semua field wajib diisi!";
            } elseif (
                strlen($id_pelanggan) > 5 ||
                mb_strlen($nama_pelanggan) > 20 ||
                strlen($no_hp) > 13 ||
                mb_strlen($alamat) > 30
            ) {
                $message = "Panjang data melebihi batas kolom!";
            } else {

                $stmt = $koneksi->prepare(
                    "UPDATE tbl_pelanggan_030
                     SET nama_pelanggan = ?,
                         no_hp = ?,
                         alamat = ?
                     WHERE id_pelanggan = ?"
                );

                $stmt->bind_param(
                    "ssss",
                    $nama_pelanggan,
                    $no_hp,
                    $alamat,
                    $id_pelanggan
                );

                $stmt->execute();
                $stmt->close();

                header("Location: pelanggan.php?success=2");
                exit();
            }
        }

        // HAPUS DATA
        if ($aksi === 'delete') {

            $id_pelanggan = trim($_POST['id_pelanggan'] ?? '');

            $stmt = $koneksi->prepare(
                "DELETE FROM tbl_pelanggan_030
                 WHERE id_pelanggan = ?"
            );

            $stmt->bind_param("s", $id_pelanggan);
            $stmt->execute();
            $stmt->close();

            header("Location: pelanggan.php?success=3");
            exit();
        }

    } catch (mysqli_sql_exception $e) {

        if ($e->getCode() == 1451) {
            $message = "Data pelanggan tidak dapat dihapus karena masih digunakan pada data pesanan.";
        } elseif ($e->getCode() == 1062) {
            $message = "ID Pelanggan sudah terdaftar!";
        } else {
            error_log($e->getMessage());
            $message = "Operasi database gagal. Periksa kembali data.";
        }
    }
}

// AMBIL DATA UNTUK EDIT
if (isset($_GET['edit'])) {

    $id_pelanggan = trim($_GET['edit']);

    $stmt = $koneksi->prepare(
        "SELECT * FROM tbl_pelanggan_030
         WHERE id_pelanggan = ?"
    );

    $stmt->bind_param("s", $id_pelanggan);
    $stmt->execute();

    $result_edit = $stmt->get_result();
    $edit_pelanggan = $result_edit->fetch_assoc();

    $stmt->close();

    if (!$edit_pelanggan) {
        $message = "Data pelanggan tidak ditemukan!";
    }
}

// TAMPILKAN DATA PELANGGAN
$result = $koneksi->query(
    "SELECT id_pelanggan, nama_pelanggan, no_hp, alamat
     FROM tbl_pelanggan_030
     ORDER BY id_pelanggan ASC"
);

$pesan_sukses = [
    '1' => 'Data pelanggan berhasil ditambahkan!',
    '2' => 'Data pelanggan berhasil diperbarui!',
    '3' => 'Data pelanggan berhasil dihapus!'
];

$success = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - THREAD & CO.</title>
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
<div class="container">

    <h2>Data Pelanggan</h2>

    <?php if ($message !== ''): ?>
        <div class="alert error">
            <?= aman($message); ?>
        </div>
    <?php endif; ?>
     <?php if (isset($pesan_sukses[$success])): ?>
        <div class="alert success">
            <?= aman($pesan_sukses[$success]); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="pelanggan.php">
        <h3>
            <?= $edit_pelanggan
                ? "Edit Data Pelanggan"
                : "Tambah Data Pelanggan"; ?>
        </h3>
<input type="hidden"
               name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden"
               name="aksi"
               value="<?= $edit_pelanggan ? 'update' : 'create'; ?>">
               <label>ID Pelanggan:</label>
        <input type="text"
               name="id_pelanggan"
               maxlength="5"
               placeholder="Contoh: PL005"
               value="<?= aman($edit_pelanggan['id_pelanggan'] ?? ''); ?>"
               <?= $edit_pelanggan ? 'readonly' : ''; ?>
               required>
                 <label>Nama Pelanggan:</label>
        <input type="text"
               name="nama_pelanggan"
               maxlength="20"
               placeholder="Masukkan Nama Pelanggan"
               value="<?= aman($edit_pelanggan['nama_pelanggan'] ?? ''); ?>"
               required>
               <label>No HP:</label>
        <input type="text"
               name="no_hp"
               maxlength="13"
               placeholder="Masukkan Nomor HP"
               value="<?= aman($edit_pelanggan['no_hp'] ?? ''); ?>"
               required>

        <label>Alamat:</label>
        <input type="text"
               name="alamat"
               maxlength="30"
               placeholder="Masukkan Alamat"
               value="<?= aman($edit_pelanggan['alamat'] ?? ''); ?>"
               required>

        <button type="submit">
            <?= $edit_pelanggan ? "Update Data" : "Tambah Data"; ?>
        </button>

        <?php if ($edit_pelanggan): ?>
            <a href="pelanggan.php" class="btn-cancel">
                Batal
            </a>
        <?php endif; ?>

    </form>
    <h3>Daftar Pelanggan</h3>

    <table>
        <thead>
            <tr>
                <th>ID Pelanggan</th>
                <th>Nama Pelanggan</th>
                <th>No HP</th>
                <th>Alamat</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
 <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>
                    <td><?= aman($row['id_pelanggan']); ?></td>
                    <td><?= aman($row['nama_pelanggan']); ?></td>
                    <td><?= aman($row['no_hp']); ?></td>
                    <td><?= aman($row['alamat']); ?></td>

                    <td>
                        <a href="pelanggan.php?edit=<?= urlencode($row['id_pelanggan']); ?>"
                           class="btn-edit">
                            Edit
                        </a>
                <form method="POST"
                              action="pelanggan.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus data pelanggan ini?');">
                               <input type="hidden"
                                   name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">

                            <input type="hidden"
                                   name="aksi"
                                   value="delete">

                            <input type="hidden"
                                   name="id_pelanggan"
                                   value="<?= aman($row['id_pelanggan']); ?>">

                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>

                        </form>
                    </td>
                </tr>
                 <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="5" style="text-align:center;">
                    Belum ada data pelanggan.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>
    </table>
     <a href="index.php" class="btn-back">
        Kembali ke Home
    </a>

</div>

<footer>
    <p>© 2026 THREAD & CO. All rights reserved.</p>
    <p>Contact: indryjulia897@gmail.com</p>
</footer>

</body>
</html>