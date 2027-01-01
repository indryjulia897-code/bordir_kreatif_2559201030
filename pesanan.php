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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pesanan | THREAD & CO.</title>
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

    <h2>Data Pesanan</h2>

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
        <form method="POST" action="pesanan.php">

        <h3>
            <?= $edit_pesanan ? "Edit Data Pesanan" : "Tambah Data Pesanan"; ?>
        </h3>

        <input type="hidden"
               name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden"
               name="aksi"
               value="<?= $edit_pesanan ? 'update' : 'create'; ?>">

        <label>ID Pesanan:</label>

        <input type="text"
               name="id_pesanan"
               maxlength="5"
               placeholder="Contoh: PS005"
               value="<?= aman($edit_pesanan['id_pesanan'] ?? ''); ?>"
               <?= $edit_pesanan ? 'readonly' : ''; ?>
               required>

        <label>Pelanggan:</label>

        <select name="id_pelanggan" required>

            <option value="">-- Pilih Pelanggan --</option>

            <?php foreach ($pelanggan_list as $p): ?>

                <option
                    value="<?= aman($p['id_pelanggan']); ?>"
                    <?= (string)($edit_pesanan['id_pelanggan'] ?? '') === (string)$p['id_pelanggan'] ? 'selected' : ''; ?>
                >
                    <?= aman($p['id_pelanggan']); ?> -
                    <?= aman($p['nama_pelanggan']); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Tanggal Pesanan:</label>

        <input type="date"
               name="tanggal_pesanan"
               value="<?= aman($edit_pesanan['tanggal_pesanan'] ?? ''); ?>"
               required>

        <label>Tanggal Deadline:</label>

        <input type="date"
               name="tanggal_deadline"
               value="<?= aman($edit_pesanan['tanggal_deadline'] ?? ''); ?>"
               required>

        <label>Tanggal Pengambilan:</label>

        <input type="date"
               name="tanggal_pengambilan"
               value="<?= aman($edit_pesanan['tanggal_pengambilan'] ?? ''); ?>">

        <label>Jenis Bahan:</label>

        <input type="text"
               name="jenis_bahan"
               maxlength="100"
               placeholder="Contoh: Katun"
               value="<?= aman($edit_pesanan['jenis_bahan'] ?? ''); ?>"
               required>

        <label>Catatan Pesanan:</label>

        <textarea name="catatan_pesanan"
                  rows="4"
                  placeholder="Masukkan catatan pesanan"><?= aman($edit_pesanan['catatan_pesanan'] ?? ''); ?></textarea>

        <label>Status Pesanan:</label>

        <select name="status_pesanan" required>

            <option value="">-- Pilih Status --</option>

            <?php
            $status = ['Menunggu', 'Diproses', 'Selesai', 'Diambil'];
            ?>

            <?php foreach ($status as $st): ?>

                <option
                    value="<?= aman($st); ?>"
                    <?= ($edit_pesanan['status_pesanan'] ?? '') === $st ? 'selected' : ''; ?>
                >
                    <?= aman($st); ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">
            <?= $edit_pesanan ? "Update Data" : "Tambah Data"; ?>
        </button>

        <?php if ($edit_pesanan): ?>

            <a href="pesanan.php" class="btn-cancel">
                Batal
            </a>

        <?php endif; ?>

    </form>
        <h3>Daftar Pesanan</h3>

    <table>

        <thead>
            <tr>
                <th>ID Pesanan</th>
                <th>Pelanggan</th>
                <th>Tanggal Pesanan</th>
                <th>Deadline</th>
                <th>Pengambilan</th>
                <th>Jenis Bahan</th>
                <th>Catatan</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($row = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= aman($row['id_pesanan']); ?></td>

                    <td>
                        <?= aman($row['nama_pelanggan'] ?? $row['id_pelanggan']); ?>
                    </td>

                    <td><?= aman($row['tanggal_pesanan']); ?></td>

                    <td><?= aman($row['tanggal_deadline']); ?></td>

                    <td>
                        <?= aman($row['tanggal_pengambilan'] ?? '-'); ?>
                    </td>

                    <td><?= aman($row['jenis_bahan']); ?></td>

                    <td><?= aman($row['catatan_pesanan']); ?></td>

                    <td><?= aman($row['status_pesanan']); ?></td>

                    <td>

                        <a href="pesanan.php?edit=<?= urlencode($row['id_pesanan']); ?>"
                           class="btn-edit">
                            Edit
                        </a>

                        <form method="POST"
                              action="pesanan.php"
                              onsubmit="return confirm('Yakin ingin menghapus data pesanan ini?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= aman($_SESSION['csrf_token']); ?>">

                            <input type="hidden"
                                   name="aksi"
                                   value="delete">

                            <input type="hidden"
                                   name="id_pesanan"
                                   value="<?= aman($row['id_pesanan']); ?>">

                            <button type="submit" class="btn-delete">
                                Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="9">
                    Belum ada data pesanan.
                </td>
            </tr>

        <?php endif; ?>

        </tbody>

    </table>

    <a href="index.php" class="btn-back">
        Kembali ke Dashboard
    </a>

</div>
<footer>
    <p>&copy; 2027 THREAD & CO. All rights reserved.</p>

    <p>
        <a href="#">Instagram</a>
        <a href="#">TikTok</a>
        <a href="#">YouTube</a>
    </p>

    <p>
        Contact:
        <a href="mailto:indryjulia897@gmail.com">
            indryjulia897@gmail.com
        </a>
    </p>
</footer>

</body>
</html>