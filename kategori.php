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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori - THREAD & CO.</title>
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

    <h2>Data Kategori</h2>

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
        <form method="POST" action="kategori.php">

        <h3>
            <?= $edit_kategori
                ? "Edit Data Kategori"
                : "Tambah Data Kategori"; ?>
        </h3>

        <input type="hidden"
               name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden"
               name="aksi"
               value="<?= $edit_kategori ? 'update' : 'create'; ?>">

        <label>ID Kategori:</label>
        <input type="text"
               name="id_kategori"
               maxlength="5"
               placeholder="Contoh: KG006"
               value="<?= aman($edit_kategori['id_kategori'] ?? ''); ?>"
               <?= $edit_kategori ? 'readonly' : ''; ?>
               required>

        <label>Nama Kategori:</label>
        <input type="text"
               name="nama_kategori"
               maxlength="100"
               placeholder="Masukkan Nama Kategori"
               value="<?= aman($edit_kategori['nama_kategori'] ?? ''); ?>"
               required>

        <label>Deskripsi:</label>
        <textarea name="deskripsi"
                  rows="4"
                  placeholder="Masukkan Deskripsi Kategori"
                  required><?= aman($edit_kategori['deskripsi'] ?? ''); ?></textarea>

        <button type="submit">
            <?= $edit_kategori ? "Update Data" : "Tambah Data"; ?>
        </button>

        <?php if ($edit_kategori): ?>
            <a href="kategori.php" class="btn-cancel">
                Batal
            </a>
        <?php endif; ?>

    </form>
        <h3>Daftar Kategori</h3>

    <table>
        <thead>
            <tr>
                <th>ID Kategori</th>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>
                    <td><?= aman($row['id_kategori']); ?></td>
                    <td><?= aman($row['nama_kategori']); ?></td>
                    <td><?= aman($row['deskripsi']); ?></td>

                    <td>
                        <a href="kategori.php?edit=<?= urlencode($row['id_kategori']); ?>"
                           class="btn-edit">
                            Edit
                        </a>

                        <form method="POST"
                              action="kategori.php"
                              style="display:inline;"
                              onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">

                            <input type="hidden"
                                   name="aksi"
                                   value="delete">

                            <input type="hidden"
                                   name="id_kategori"
                                   value="<?= aman($row['id_kategori']); ?>">

                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>

                        </form>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="4" style="text-align:center;">
                    Belum ada data kategori.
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