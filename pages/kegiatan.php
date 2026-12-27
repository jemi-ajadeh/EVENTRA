<?php

require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$error = '';
$edit = null;

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM kegiatan WHERE id = ?');
    $statement->execute([(int) $_GET['edit']]);
    $edit = $statement->fetch();

    if (!$edit) {
        flash('Kegiatan tidak ditemukan.', 'error');
        header('Location: kegiatan.php');
        exit;
    }
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $statement = $pdo->prepare('DELETE FROM kegiatan WHERE id = ?');

    try {
        $statement->execute([$id]);
        flash('Kegiatan berhasil dihapus.');
    } catch (PDOException $exception) {
        flash('Kegiatan tidak dapat dihapus karena memiliki data pendaftaran.', 'error');
    }

    header('Location: kegiatan.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $kategori = (int) ($_POST['kategori_id'] ?? 0);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu = $_POST['waktu'] ?? '';
    $lokasi = trim($_POST['lokasi'] ?? '');
    $kuota = (int) ($_POST['kuota'] ?? 0);
    $status = $_POST['status'] ?? 'Aktif';

    if (
        $judul === ''
        || !$kategori
        || $deskripsi === ''
        || !$tanggal
        || !$waktu
        || $lokasi === ''
        || $kuota < 1
        || !in_array($status, ['Aktif', 'Nonaktif'], true)
    ) {
        $error = 'Periksa kembali semua kolom. Kuota minimal 1.';
    } else {
        try {
            if ($id) {
                $count = $pdo->prepare(
                    "SELECT COUNT(*)
                    FROM pendaftaran
                    WHERE kegiatan_id = ?
                        AND status IN ('Menunggu', 'Diterima')"
                );
                $count->execute([$id]);

                if ($kuota < (int) $count->fetchColumn()) {
                    throw new RuntimeException(
                        'Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah terdaftar.'
                    );
                }
            }

            $poster = upload_image();

            if ($id) {
                if ($poster) {
                    $statement = $pdo->prepare(
                        'UPDATE kegiatan
                        SET judul = ?, kategori_id = ?, deskripsi = ?, tanggal = ?,
                            waktu = ?, lokasi = ?, kuota = ?, status = ?, poster = ?
                        WHERE id = ?'
                    );
                    $statement->execute([
                        $judul,
                        $kategori,
                        $deskripsi,
                        $tanggal,
                        $waktu,
                        $lokasi,
                        $kuota,
                        $status,
                        $poster,
                        $id,
                    ]);
                } else {
                    $statement = $pdo->prepare(
                        'UPDATE kegiatan
                        SET judul = ?, kategori_id = ?, deskripsi = ?, tanggal = ?,
                            waktu = ?, lokasi = ?, kuota = ?, status = ?
                        WHERE id = ?'
                    );
                    $statement->execute([
                        $judul,
                        $kategori,
                        $deskripsi,
                        $tanggal,
                        $waktu,
                        $lokasi,
                        $kuota,
                        $status,
                        $id,
                    ]);
                }

                flash('Kegiatan berhasil diperbarui.');
            } else {
                $statement = $pdo->prepare(
                    'INSERT INTO kegiatan (
                        judul, kategori_id, deskripsi, tanggal, waktu, lokasi,
                        kuota, status, poster, admin_id
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statement->execute([
                    $judul,
                    $kategori,
                    $deskripsi,
                    $tanggal,
                    $waktu,
                    $lokasi,
                    $kuota,
                    $status,
                    $poster,
                    $_SESSION['user_id'],
                ]);

                flash('Kegiatan berhasil ditambahkan.');
            }

            header('Location: kegiatan.php');
            exit;
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}

$categories = $pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();
$rows = $pdo->query(
    "SELECT e.*, c.nama kategori,
        (
            SELECT COUNT(*)
            FROM pendaftaran p
            WHERE p.kegiatan_id = e.id
                AND p.status IN ('Menunggu', 'Diterima')
        ) peserta
    FROM kegiatan e
    JOIN kategori c ON c.id = e.kategori_id
    ORDER BY e.tanggal DESC"
)->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola Kegiatan — EVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app-body">
    <aside class="sidebar">
        <a class="brand" href="../index.php">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <div class="side-label">WORKSPACE</div>
        <a class="side-link" href="dashboard.php">▦ <span>Dashboard</span></a>
        <a class="side-link active" href="kegiatan.php">✦ <span>Kelola Kegiatan</span></a>
        <a class="side-link" href="kategori.php">▤ <span>Kategori</span></a>
        <a class="side-link" href="peserta.php">♙ <span>Data Peserta</span></a>

        <div class="side-bottom">
            <div class="user-mini">
                <div class="user-avatar">A</div>
                <div>
                    <b><?= e($_SESSION['nama']) ?></b>
                    <small>Admin</small>
                </div>
            </div>
            <a class="side-link" href="../auth/logout.php">↪ <span>Keluar</span></a>
        </div>
    </aside>

    <main class="app-main">
        <header class="topbar">
            <div>
                <span class="eyebrow">EVENT MANAGEMENT</span>
                <h1>Kelola kegiatan</h1>
                <p class="muted">Buat, perbarui, dan atur kuota kegiatan kampus.</p>
            </div>
        </header>

        <?php show_flash(); ?>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="panel form-panel">
            <h2><?= $edit ? 'Edit kegiatan' : 'Tambah kegiatan baru' ?></h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">

                <div class="form-grid">
                    <label>
                        Nama kegiatan
                        <input
                            name="judul"
                            required
                            value="<?= e($edit['judul'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Kategori
                        <select name="kategori_id" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= $category['id'] ?>"
                                    <?= ($edit['kategori_id'] ?? '') == $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($category['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label>
                        Tanggal
                        <input
                            type="date"
                            name="tanggal"
                            required
                            value="<?= e($edit['tanggal'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Waktu
                        <input
                            type="time"
                            name="waktu"
                            required
                            value="<?= e($edit['waktu'] ?? '09:00') ?>"
                        >
                    </label>

                    <label>
                        Lokasi
                        <input
                            name="lokasi"
                            required
                            value="<?= e($edit['lokasi'] ?? '') ?>"
                        >
                    </label>

                    <label>
                        Kuota peserta
                        <input
                            type="number"
                            name="kuota"
                            min="1"
                            required
                            value="<?= e($edit['kuota'] ?? 50) ?>"
                        >
                    </label>

                    <label>
                        Status
                        <select name="status">
                            <option <?= ($edit['status'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>
                                Aktif
                            </option>
                            <option <?= ($edit['status'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>
                                Nonaktif
                            </option>
                        </select>
                    </label>

                    <label>
                        Poster <span class="muted">(JPG/PNG/WEBP, maks 2 MB)</span>
                        <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp">
                    </label>
                </div>

                <label>
                    Deskripsi
                    <textarea name="deskripsi" rows="4" required><?= e($edit['deskripsi'] ?? '') ?></textarea>
                </label>

                <div class="form-actions">
                    <?php if ($edit): ?>
                        <a class="btn btn-outline" href="kegiatan.php">Batal edit</a>
                    <?php endif; ?>
                    <button class="btn btn-primary">
                        <?= $edit ? 'Simpan perubahan' : 'Tambah kegiatan' ?>
                    </button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>Daftar kegiatan</h2>
                    <p class="muted">Semua kegiatan yang tersimpan.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Peserta / Kuota</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><b><?= e($row['judul']) ?></b></td>
                                <td><?= e($row['kategori']) ?></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                <td><?= $row['peserta'] ?> / <?= $row['kuota'] ?></td>
                                <td><?= e($row['status']) ?></td>
                                <td>
                                    <a class="table-action" href="?edit=<?= $row['id'] ?>">Edit</a>
                                    ·
                                    <a
                                        class="table-action danger-text"
                                        href="?hapus=<?= $row['id'] ?>"
                                        onclick="return confirm('Hapus kegiatan ini?')"
                                    >
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
