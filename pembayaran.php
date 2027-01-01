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
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {

    $id = (string)$_GET['edit'];

    $stmt = $koneksi->prepare("
        SELECT *
        FROM tbl_pembayaran_030
        WHERE id_pembayaran = ?
    ");

    $stmt->bind_param("s", $id);
    $stmt->execute();

    $data = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($data) {
        $input = $data;
        $edit = true;
    } else {
        $message = 'Data pembayaran tidak ditemukan.';
    }
}

$data_pesanan = $koneksi->query("
    SELECT
        p.id_pesanan,
        pl.nama_pelanggan
    FROM tbl_pesanan_030 p
    JOIN tbl_pelanggan_030 pl
        ON p.id_pelanggan = pl.id_pelanggan
    ORDER BY p.id_pesanan ASC
");

$result = $koneksi->query("
    SELECT
        b.id_pembayaran,
        b.id_pesanan,
        b.tanggal_pembayaran,
        b.metode_pembayaran,
        b.jumlah_bayar,
        b.status_pembayaran,
        pl.nama_pelanggan
    FROM tbl_pembayaran_030 b
    JOIN tbl_pesanan_030 p
        ON b.id_pesanan = p.id_pesanan
    JOIN tbl_pelanggan_030 pl
        ON p.id_pelanggan = pl.id_pelanggan
    ORDER BY b.tanggal_pembayaran DESC, b.id_pembayaran ASC
");

$pesan_sukses = [
    '1' => 'Data pembayaran berhasil ditambahkan!',
    '2' => 'Data pembayaran berhasil diperbarui!',
    '3' => 'Data pembayaran berhasil dihapus!'
];

$success = (string)($_GET['success'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pembayaran - THREAD & CO.</title>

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

    <h2>DATA PEMBAYARAN</h2>

    <?php if ($message !== ''): ?>
        <p><?= aman($message) ?></p>
    <?php endif; ?>

    <?php if (isset($pesan_sukses[$success])): ?>
        <p><?= aman($pesan_sukses[$success]) ?></p>
    <?php endif; ?>
        <form method="POST" action="pembayaran.php">

        <h3>
            <?= $edit ? 'Edit Data Pembayaran' : 'Tambah Data Pembayaran' ?>
        </h3>

        <input type="hidden" name="csrf_token"
            value="<?= aman($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="aksi"
            value="<?= $edit ? 'update' : 'create' ?>">

        <label>ID Pembayaran</label>

        <input
            type="text"
            name="id_pembayaran"
            maxlength="5"
            placeholder="Contoh: PB005"
            value="<?= aman($input['id_pembayaran']) ?>"
            <?= $edit ? 'readonly' : '' ?>
            required
        >

        <label>Pesanan</label>

        <select name="id_pesanan" required>

            <option value="">-- Pilih Pesanan --</option>

            <?php while ($p = $data_pesanan->fetch_assoc()): ?>

                <option
                    value="<?= aman($p['id_pesanan']) ?>"
                    <?= $input['id_pesanan'] === $p['id_pesanan'] ? 'selected' : '' ?>
                >
                    <?= aman($p['id_pesanan'] . ' - ' . $p['nama_pelanggan']) ?>
                </option>

            <?php endwhile; ?>

        </select>

        <label>Tanggal Pembayaran</label>

        <input
            type="date"
            name="tanggal_pembayaran"
            value="<?= aman(substr($input['tanggal_pembayaran'], 0, 10)) ?>"
            required
        >

        <label>Metode Pembayaran</label>

        <select name="metode_pembayaran" required>

            <option value="">-- Pilih Metode --</option>

            <?php foreach ($metode as $m): ?>

                <option
                    value="<?= aman($m) ?>"
                    <?= $input['metode_pembayaran'] === $m ? 'selected' : '' ?>
                >
                    <?= aman($m) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <label>Jumlah Bayar</label>

        <input
            type="number"
            name="jumlah_bayar"
            min="0"
            step="0.01"
            value="<?= aman($input['jumlah_bayar']) ?>"
            required
        >

        <label>Status Pembayaran</label>

        <select name="status_pembayaran" required>

            <option value="">-- Pilih Status --</option>

            <?php foreach ($status as $st): ?>

                <option
                    value="<?= aman($st) ?>"
                    <?= $input['status_pembayaran'] === $st ? 'selected' : '' ?>
                >
                    <?= aman($st) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">
            <?= $edit ? 'Update Data' : 'Simpan Data' ?>
        </button>

        <?php if ($edit): ?>
            <a href="pembayaran.php">Batal</a>
        <?php endif; ?>

    </form>
        <h3>Daftar Pembayaran</h3>

    <table>

        <thead>
            <tr>
                <th>ID Pembayaran</th>
                <th>ID Pesanan</th>
                <th>Nama Pelanggan</th>
                <th>Tanggal Pembayaran</th>
                <th>Metode</th>
                <th>Jumlah Bayar</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!$result->num_rows): ?>

                <tr>
                    <td colspan="8">Belum ada data pembayaran.</td>
                </tr>

            <?php endif; ?>

            <?php while ($r = $result->fetch_assoc()): ?>

                <tr>

                    <td><?= aman($r['id_pembayaran']) ?></td>
                    <td><?= aman($r['id_pesanan']) ?></td>
                    <td><?= aman($r['nama_pelanggan']) ?></td>
                    <td><?= aman($r['tanggal_pembayaran']) ?></td>
                    <td><?= aman($r['metode_pembayaran']) ?></td>
                    <td><?= aman(rp($r['jumlah_bayar'])) ?></td>
                    <td><?= aman($r['status_pembayaran']) ?></td>

                    <td>

                        <a href="pembayaran.php?edit=<?= urlencode($r['id_pembayaran']) ?>">
                            Edit
                        </a>

                        <form method="POST" action="pembayaran.php">

                            <input type="hidden" name="csrf_token"
                                value="<?= aman($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="aksi" value="delete">

                            <input type="hidden" name="id_pembayaran"
                                value="<?= aman($r['id_pembayaran']) ?>">

                            <button type="submit"
                                onclick="return confirm('Yakin ingin menghapus pembayaran ini?')">
                                Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

</div>
<footer>
    <p>&copy; 2026 THREAD & CO. All rights reserved.</p>
    <p>Contact: indryjulia897@gmail.com</p>
</footer>

</body>
</html>