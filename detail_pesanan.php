<?php
session_start();
require_once 'koneksi.php';

if (!isset($koneksi) && isset($conn)) {
    $koneksi = $conn;
}

if (!isset($koneksi) && isset($mysqli)) {
    $koneksi = $mysqli;
}

if (!($koneksi instanceof mysqli)) {
    die("Koneksi database tidak tersedia.");
}

$koneksi->set_charset("utf8mb4");

function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$edit_detail = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Token tidak valid.");
    }

    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'create') {
            $id_detail_pesanan = trim($_POST['id_detail_pesanan']);
            $id_pesanan = trim($_POST['id_pesanan']);
            $id_layanan = trim($_POST['id_layanan']);
            $jumlah = (int) $_POST['jumlah'];
            $tarif_saat_transaksi = (float) $_POST['tarif_saat_transaksi'];
            $ukuran_bordir = trim($_POST['ukuran_bordir']);
            $keterangan = trim($_POST['keterangan']);

            if ($id_detail_pesanan === '' || $id_pesanan === '' || $id_layanan === '' || $jumlah <= 0 || $tarif_saat_transaksi < 0) {
                throw new Exception("Data wajib diisi dengan benar.");
            }

            $stmt = $koneksi->prepare("INSERT INTO tbl_detail_pesanan_030
                (id_detail_pesanan, id_pesanan, id_layanan, jumlah, tarif_saat_transaksi, ukuran_bordir, keterangan)
                VALUES (?, ?, ?, ?, ?, NULLIF(?, ''), NULLIF(?, ''))");

            $stmt->bind_param("sssidss", $id_detail_pesanan, $id_pesanan, $id_layanan, $jumlah, $tarif_saat_transaksi, $ukuran_bordir, $keterangan);
            $stmt->execute();
            $stmt->close();

            header("Location: detail_pesanan.php?success=tambah");
            exit();
        }
                if ($aksi === 'update') {
            $id_detail_pesanan = trim($_POST['id_detail_pesanan']);
            $id_pesanan = trim($_POST['id_pesanan']);
            $id_layanan = trim($_POST['id_layanan']);
            $jumlah = (int) $_POST['jumlah'];
            $tarif_saat_transaksi = (float) $_POST['tarif_saat_transaksi'];
            $ukuran_bordir = trim($_POST['ukuran_bordir']);
            $keterangan = trim($_POST['keterangan']);

            if ($id_detail_pesanan === '' || $id_pesanan === '' || $id_layanan === '' || $jumlah <= 0 || $tarif_saat_transaksi < 0) {
                throw new Exception("Data wajib diisi dengan benar.");
            }

            $stmt = $koneksi->prepare("UPDATE tbl_detail_pesanan_030 SET
                id_pesanan = ?,
                id_layanan = ?,
                jumlah = ?,
                tarif_saat_transaksi = ?,
                ukuran_bordir = NULLIF(?, ''),
                keterangan = NULLIF(?, '')
                WHERE id_detail_pesanan = ?");

            $stmt->bind_param("ssidsss", $id_pesanan, $id_layanan, $jumlah, $tarif_saat_transaksi, $ukuran_bordir, $keterangan, $id_detail_pesanan);
            $stmt->execute();
            $stmt->close();

            header("Location: detail_pesanan.php?success=edit");
            exit();
        }
                if ($aksi === 'delete') {
            $id_detail_pesanan = trim($_POST['id_detail_pesanan']);

            $stmt = $koneksi->prepare("DELETE FROM tbl_detail_pesanan_030 WHERE id_detail_pesanan = ?");
            $stmt->bind_param("s", $id_detail_pesanan);
            $stmt->execute();
            $stmt->close();

            header("Location: detail_pesanan.php?success=hapus");
            exit();
        }

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $message = "ID detail pesanan sudah digunakan.";
        } elseif ($e->getCode() == 1452) {
            $message = "Data pesanan atau layanan tidak ditemukan.";
        } elseif ($e->getCode() == 1451) {
            $message = "Data tidak dapat dihapus karena masih digunakan.";
        } else {
            $message = "Terjadi kesalahan: " . $e->getMessage();
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
}
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];

    $stmt = $koneksi->prepare("SELECT * FROM tbl_detail_pesanan_030 WHERE id_detail_pesanan = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $edit_detail = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$data_pesanan = $koneksi->query("SELECT id_pesanan FROM tbl_pesanan_030 ORDER BY id_pesanan ASC");

$data_layanan = $koneksi->query("SELECT id_layanan, nama_layanan, tarif FROM tbl_layanan_030 ORDER BY id_layanan ASC");

$data_detail = $koneksi->query("
    SELECT d.*, p.id_pesanan, l.nama_layanan
    FROM tbl_detail_pesanan_030 d
    JOIN tbl_pesanan_030 p ON d.id_pesanan = p.id_pesanan
    JOIN tbl_layanan_030 l ON d.id_layanan = l.id_layanan
    ORDER BY d.id_detail_pesanan ASC
");

$pesan_sukses = [
    'tambah' => 'Data detail pesanan berhasil ditambahkan.',
    'edit' => 'Data detail pesanan berhasil diperbarui.',
    'hapus' => 'Data detail pesanan berhasil dihapus.'
];

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Detail Pesanan | THREAD & CO.</title>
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

<main class="container">

    <h2>DATA DETAIL PESANAN</h2>

    <?php if ($message !== ''): ?>
        <p><?= aman($message) ?></p>
    <?php endif; ?>

    <?php if (isset($pesan_sukses[$success])): ?>
        <p><?= aman($pesan_sukses[$success]) ?></p>
    <?php endif; ?>
        <h3><?= $edit_detail ? 'Edit Detail Pesanan' : 'Tambah Detail Pesanan' ?></h3>

    <form method="POST" action="detail_pesanan.php">

        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="aksi" value="<?= $edit_detail ? 'update' : 'create' ?>">

        <label>ID Detail Pesanan</label>
        <input type="text" name="id_detail_pesanan"
            maxlength="5"
            value="<?= aman($edit_detail['id_detail_pesanan'] ?? '') ?>"
            <?= $edit_detail ? 'readonly' : 'required' ?>>

        <label>ID Pesanan</label>
        <select name="id_pesanan" required>
            <option value="">Pilih Pesanan</option>
            <?php while ($p = $data_pesanan->fetch_assoc()): ?>
                <option value="<?= aman($p['id_pesanan']) ?>"
                    <?= ($edit_detail['id_pesanan'] ?? '') == $p['id_pesanan'] ? 'selected' : '' ?>>
                    <?= aman($p['id_pesanan']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Nama Layanan</label>
        <select name="id_layanan" required>
            <option value="">Pilih Layanan</option>
            <?php while ($l = $data_layanan->fetch_assoc()): ?>
                <option value="<?= aman($l['id_layanan']) ?>"
                    <?= ($edit_detail['id_layanan'] ?? '') == $l['id_layanan'] ? 'selected' : '' ?>>
                    <?= aman($l['id_layanan']) ?> - <?= aman($l['nama_layanan']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Jumlah</label>
        <input type="number" name="jumlah" min="1" required
            value="<?= aman($edit_detail['jumlah'] ?? '') ?>">

        <label>Tarif Saat Transaksi</label>
        <input type="number" name="tarif_saat_transaksi" min="0" step="0.01" required
            value="<?= aman($edit_detail['tarif_saat_transaksi'] ?? '') ?>">

        <label>Ukuran Bordir</label>
        <input type="text" name="ukuran_bordir" maxlength="50"
            value="<?= aman($edit_detail['ukuran_bordir'] ?? '') ?>">

        <label>Keterangan</label>
        <textarea name="keterangan"><?= aman($edit_detail['keterangan'] ?? '') ?></textarea>

        <button type="submit">
            <?= $edit_detail ? 'Update Data' : 'Simpan Data' ?>
        </button>

        <?php if ($edit_detail): ?>
            <a href="detail_pesanan.php">Batal Edit</a>
        <?php endif; ?>

    </form>
        <h3>Daftar Detail Pesanan</h3>

    <table>
        <thead>
            <tr>
                <th>ID Detail</th>
                <th>ID Pesanan</th>
                <th>Nama Layanan</th>
                <th>Jumlah</th>
                <th>Tarif</th>
                <th>Ukuran Bordir</th>
                <th>Keterangan</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($d = $data_detail->fetch_assoc()): ?>
                <tr>
                    <td><?= aman($d['id_detail_pesanan']) ?></td>
                    <td><?= aman($d['id_pesanan']) ?></td>
                    <td><?= aman($d['nama_layanan']) ?></td>
                    <td><?= aman($d['jumlah']) ?></td>
                    <td>Rp <?= number_format($d['tarif_saat_transaksi'], 0, ',', '.') ?></td>
                    <td><?= aman($d['ukuran_bordir'] ?? '-') ?></td>
                    <td><?= aman($d['keterangan'] ?? '-') ?></td>
                    <td>
                        <a href="detail_pesanan.php?edit=<?= urlencode($d['id_detail_pesanan']) ?>">Edit</a>

                        <form method="POST" action="detail_pesanan.php">
                            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="aksi" value="delete">
                            <input type="hidden" name="id_detail_pesanan" value="<?= aman($d['id_detail_pesanan']) ?>">
                            <button type="submit" onclick="return confirm('Yakin ingin menghapus data ini?')">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

</main>
<footer>
    <p>&copy; 2026 THREAD & CO. All rights reserved.</p>
</footer>

</body>
</html>