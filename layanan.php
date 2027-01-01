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
    <section class="layanan-card">

    <h2>
        <?= $data_edit ? 'Edit Data Layanan' : 'Tambah Layanan Baru'; ?>
    </h2>

    <form method="POST" class="layanan-form">

        <input type="hidden" name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="aksi"
               value="<?= $data_edit ? 'edit' : 'tambah'; ?>">

        <div>
            <label>ID Layanan</label>
            <input type="text" name="id_layanan"
                   maxlength="5" required
                   value="<?= aman($data_edit['id_layanan'] ?? ''); ?>"
                   <?= $data_edit ? 'readonly' : ''; ?>>
        </div>

        <div>
            <label>Kategori</label>
            <select name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>

                <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) : ?>
                    <option value="<?= aman($kategori['id_kategori']); ?>"
                        <?= (
                            isset($data_edit['id_kategori']) &&
                            $data_edit['id_kategori'] === $kategori['id_kategori']
                        ) ? 'selected' : ''; ?>>

                        <?= aman($kategori['nama_kategori']); ?>

                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="full-width">
            <label>Nama Layanan</label>
            <input type="text" name="nama_layanan"
                   maxlength="100" required
                   value="<?= aman($data_edit['nama_layanan'] ?? ''); ?>">
        </div>

        <div class="full-width">
            <label>Deskripsi</label>
            <textarea name="deskripsi"><?= aman($data_edit['deskripsi'] ?? ''); ?></textarea>
        </div>

        <div>
            <label>Tarif (Rp)</label>
            <input type="number" name="tarif"
                   min="0" step="0.01" required
                   value="<?= aman($data_edit['tarif'] ?? ''); ?>">
        </div>

        <div>
            <label>Estimasi Pengerjaan (Hari)</label>
            <input type="number" name="estimasi_pengerjaan"
                   min="1" step="1" required
                   value="<?= aman($data_edit['estimasi_pengerjaan'] ?? ''); ?>">
        </div>

        <div>
            <label>Status Layanan</label>
            <select name="status_layanan" required>
                <option value="Sedia"
                    <?= ($data_edit['status_layanan'] ?? '') === 'Sedia' ? 'selected' : ''; ?>>
                    Sedia
                </option>

                <option value="Tidak tersedia"
                    <?= ($data_edit['status_layanan'] ?? '') === 'Tidak tersedia' ? 'selected' : ''; ?>>
                    Tidak tersedia
                </option>
            </select>
        </div>

        <div class="full-width">
            <button type="submit" class="btn btn-save">
                <?= $data_edit ? 'Simpan Perubahan' : 'Tambah Layanan'; ?>
            </button>

            <?php if ($data_edit) : ?>
                <a href="layanan.php" class="btn btn-cancel">Batal</a>
            <?php endif; ?>
        </div>

    </form>
</section>
<section class="layanan-card">

    <h2>
        <?= $data_edit ? 'Edit Data Layanan' : 'Tambah Layanan Baru'; ?>
    </h2>

    <form method="POST" class="layanan-form">

        <input type="hidden" name="csrf_token"
               value="<?= aman($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="aksi"
               value="<?= $data_edit ? 'edit' : 'tambah'; ?>">

        <div>
            <label>ID Layanan</label>
            <input type="text" name="id_layanan"
                   maxlength="5" required
                   value="<?= aman($data_edit['id_layanan'] ?? ''); ?>"
                   <?= $data_edit ? 'readonly' : ''; ?>>
        </div>

        <div>
            <label>Kategori</label>
            <select name="id_kategori" required>
                <option value="">-- Pilih Kategori --</option>

                <?php while ($kategori = mysqli_fetch_assoc($query_kategori)) : ?>
                    <option value="<?= aman($kategori['id_kategori']); ?>"
                        <?= (
                            isset($data_edit['id_kategori']) &&
                            $data_edit['id_kategori'] === $kategori['id_kategori']
                        ) ? 'selected' : ''; ?>>

                        <?= aman($kategori['nama_kategori']); ?>

                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="full-width">
            <label>Nama Layanan</label>
            <input type="text" name="nama_layanan"
                   maxlength="100" required
                   value="<?= aman($data_edit['nama_layanan'] ?? ''); ?>">
        </div>

        <div class="full-width">
            <label>Deskripsi</label>
            <textarea name="deskripsi"><?= aman($data_edit['deskripsi'] ?? ''); ?></textarea>
        </div>

        <div>
            <label>Tarif (Rp)</label>
            <input type="number" name="tarif"
                   min="0" step="0.01" required
                   value="<?= aman($data_edit['tarif'] ?? ''); ?>">
        </div>

        <div>
            <label>Estimasi Pengerjaan (Hari)</label>
            <input type="number" name="estimasi_pengerjaan"
                   min="1" step="1" required
                   value="<?= aman($data_edit['estimasi_pengerjaan'] ?? ''); ?>">
        </div>

        <div>
            <label>Status Layanan</label>
            <select name="status_layanan" required>
                <option value="Sedia"
                    <?= ($data_edit['status_layanan'] ?? '') === 'Sedia' ? 'selected' : ''; ?>>
                    Sedia
                </option>

                <option value="Tidak tersedia"
                    <?= ($data_edit['status_layanan'] ?? '') === 'Tidak tersedia' ? 'selected' : ''; ?>>
                    Tidak tersedia
                </option>
            </select>
        </div>

        <div class="full-width">
            <button type="submit" class="btn btn-save">
                <?= $data_edit ? 'Simpan Perubahan' : 'Tambah Layanan'; ?>
            </button>

            <?php if ($data_edit) : ?>
                <a href="layanan.php" class="btn btn-cancel">Batal</a>
            <?php endif; ?>
        </div>

    </form>
</section>
<section class="layanan-card">

    <h2>Daftar Layanan</h2>

    <div class="table-wrapper">

        <table class="table-layanan">

            <thead>
                <tr>
                    <th>No.</th>
                    <th>ID Layanan</th>
                    <th>Kategori</th>
                    <th>Nama Layanan</th>
                    <th>Deskripsi</th>
                    <th>Tarif</th>
                    <th>Estimasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php
                $no = 1;

                if (mysqli_num_rows($query_layanan) > 0) :
                    while ($layanan = mysqli_fetch_assoc($query_layanan)) :
                ?>

                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= aman($layanan['id_layanan']); ?></td>
                        <td><?= aman($layanan['nama_kategori']); ?></td>
                        <td><?= aman($layanan['nama_layanan']); ?></td>
                        <td><?= aman($layanan['deskripsi']); ?></td>

                        <td>
                            Rp <?= number_format((float)$layanan['tarif'], 0, ',', '.'); ?>
                        </td>

                        <td><?= aman($layanan['estimasi_pengerjaan']); ?> hari</td>
                        <td><?= aman($layanan['status_layanan']); ?></td>

                        <td>
                            <a class="btn btn-edit"
                               href="layanan.php?edit=<?= urlencode($layanan['id_layanan']); ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('Yakin ingin menghapus layanan ini?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= aman($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="aksi" value="hapus">

                                <input type="hidden" name="id_layanan"
                                       value="<?= aman($layanan['id_layanan']); ?>">

                                <button type="submit" class="btn btn-delete">
                                    Hapus
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php
                    endwhile;
                else :
                ?>

                    <tr>
                        <td colspan="9" style="text-align:center;">
                            Belum ada data layanan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>
</section>
<style>
    .layanan-container {
        max-width: 1150px;
        margin: 40px auto;
        padding: 25px;
    }

    .layanan-container h1 {
        color: #5c4033;
        margin-bottom: 10px;
    }

    .layanan-container p {
        color: #80675b;
    }

    .layanan-card {
        background: #fffaf5;
        padding: 25px;
        border-radius: 12px;
        margin: 25px 0;
        box-shadow: 0 2px 10px rgba(0,0,0,.08);
    }

    .layanan-form {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .layanan-form input,
    .layanan-form select,
    .layanan-form textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #d9c5b8;
        border-radius: 6px;
        box-sizing: border-box;
    }

    .layanan-form textarea {
        min-height: 90px;
        resize: vertical;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .btn {
        padding: 9px 14px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        font-size: 13px;
    }

    .btn-save {
        background: #795548;
        color: white;
    }

    .btn-edit {
        background: #c49a6c;
        color: white;
    }

    .btn-delete {
        background: #b85c5c;
        color: white;
    }

    .btn-cancel {
        background: #777;
        color: white;
    }

    .table-wrapper {
        overflow-x: auto;
    }

    .table-layanan {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .table-layanan th,
    .table-layanan td {
        padding: 12px;
        border: 1px solid #e5d8ce;
        text-align: left;
    }

    .table-layanan th {
        background: #795548;
        color: white;
    }

    .table-layanan tr:nth-child(even) {
        background: #fffaf5;
    }

    .alert {
        padding: 12px;
        border-radius: 6px;
        margin: 15px 0;
    }

    .success {
        background: #e4f3e5;
        color: #286438;
    }

    .error {
        background: #f9e2e2;
        color: #923b3b;
    }

    @media(max-width: 650px) {
        .layanan-form {
            grid-template-columns: 1fr;
        }
    }
</style>

</main>

<footer>
    <p>&copy; 2027 THREAD & CO. All rights reserved.</p>
</footer>

</body>
</html>