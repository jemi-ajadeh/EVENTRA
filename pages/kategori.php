<?php

require_once __DIR__ . '/../config/koneksi.php';
require_admin();

$error = '';
$edit = null;

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM kategori WHERE id = ?');
    $statement->execute([(int) $_GET['edit']]);
    $edit = $statement->fetch();
}

if (isset($_GET['hapus'])) {
    $statement = $pdo->prepare('DELETE FROM kategori WHERE id = ?');

    try {
        $statement->execute([(int) $_GET['hapus']]);
        flash('Kategori dihapus.');
    } catch (PDOException $exception) {
        flash('Kategori sedang digunakan oleh kegiatan.', 'error');
    }

    header('Location: kategori.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        try {
            if ($id) {
                $statement = $pdo->prepare('UPDATE kategori SET nama = ? WHERE id = ?');
                $statement->execute([$nama, $id]);
            } else {
                $statement = $pdo->prepare('INSERT INTO kategori (nama) VALUES (?)');
                $statement->execute([$nama]);
            }

            flash('Kategori berhasil disimpan.');
            header('Location: kategori.php');
            exit;
        } catch (PDOException $exception) {
            $error = 'Nama kategori sudah digunakan.';
        }
    }
}

$rows = $pdo->query(
    'SELECT c.*, COUNT(k.id) jumlah
    FROM kategori c
    LEFT JOIN kegiatan k ON k.kategori_id = c.id
    GROUP BY c.id
    ORDER BY c.nama'
)->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kategori — EVENTRA</title>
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
        <a class="side-link" href="kegiatan.php">✦ <span>Kelola Kegiatan</span></a>
        <a class="side-link active" href="kategori.php">▤ <span>Kategori</span></a>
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

    <main class="app-main narrow">
        <header class="topbar">
            <div>
                <span class="eyebrow">DATA MASTER</span>
                <h1>Kategori kegiatan</h1>
                <p class="muted">Atur pengelompokan kegiatan kampus.</p>
            </div>
        </header>

        <?php show_flash(); ?>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <section class="panel form-panel">
            <h2><?= $edit ? 'Edit kategori' : 'Tambah kategori' ?></h2>
            <form method="post" class="inline-form">
                <input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
                <input
                    name="nama"
                    required
                    placeholder="Contoh: Seminar"
                    value="<?= e($edit['nama'] ?? '') ?>"
                >
                <button class="btn btn-primary">Simpan</button>
                <?php if ($edit): ?>
                    <a class="btn btn-outline" href="kategori.php">Batal</a>
                <?php endif; ?>
            </form>
        </section>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama kategori</th>
                            <th>Jumlah kegiatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><b><?= e($row['nama']) ?></b></td>
                                <td><?= $row['jumlah'] ?></td>
                                <td>
                                    <a class="table-action" href="?edit=<?= $row['id'] ?>">Edit</a>
                                    ·
                                    <?php if (!$row['jumlah']): ?>
                                        <a
                                            class="table-action danger-text"
                                            href="?hapus=<?= $row['id'] ?>"
                                            onclick="return confirm('Hapus kategori?')"
                                        >
                                            Hapus
                                        </a>
                                    <?php else: ?>
                                        <span class="muted">Digunakan</span>
                                    <?php endif; ?>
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
