<?php

require_once __DIR__ . '/../config/koneksi.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (in_array($status, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
        $statement = $pdo->prepare('UPDATE pendaftaran SET status = ? WHERE id = ?');
        $statement->execute([$status, $id]);
        flash('Status peserta berhasil diperbarui.');
    }

    header('Location: peserta.php');
    exit;
}

$sql = 'SELECT p.*, u.nama, u.nim, u.email, k.judul kegiatan, k.kuota
    FROM pendaftaran p
    JOIN users u ON u.id = p.user_id
    JOIN kegiatan k ON k.id = p.kegiatan_id';
$args = [];

if (!empty($_GET['q'])) {
    $sql .= ' WHERE (u.nama LIKE ? OR u.nim LIKE ? OR k.judul LIKE ?)';
    $search = '%' . $_GET['q'] . '%';
    $args = [$search, $search, $search];
}

if (!empty($_GET['status'])) {
    $sql .= empty($args) ? ' WHERE ' : ' AND ';
    $sql .= 'p.status = ?';
    $args[] = $_GET['status'];
}

$sql .= ' ORDER BY p.created_at DESC';
$statement = $pdo->prepare($sql);
$statement->execute($args);
$rows = $statement->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Peserta — EVENTRA</title>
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
        <a class="side-link" href="kategori.php">▤ <span>Kategori</span></a>
        <a class="side-link active" href="peserta.php">♙ <span>Data Peserta</span></a>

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
                <span class="eyebrow">PARTICIPANT MANAGEMENT</span>
                <h1>Data peserta</h1>
                <p class="muted">Tinjau pendaftaran dan konfirmasi status keikutsertaan.</p>
            </div>
        </header>

        <?php show_flash(); ?>

        <section class="panel">
            <form class="filter-bar" method="get">
                <input
                    name="q"
                    placeholder="Cari nama, NIM, atau kegiatan..."
                    value="<?= e($_GET['q'] ?? '') ?>"
                >
                <select name="status">
                    <option value="">Semua status</option>
                    <?php foreach (['Menunggu', 'Diterima', 'Ditolak'] as $statusOption): ?>
                        <option <?= $statusOption === ($_GET['status'] ?? '') ? 'selected' : '' ?>>
                            <?= e($statusOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary">Filter</button>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Peserta</th>
                            <th>Kegiatan</th>
                            <th>Tanggal daftar</th>
                            <th>Status</th>
                            <th>Perbarui status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td>
                                    <b><?= e($row['nama']) ?></b>
                                    <small class="table-sub">
                                        <?= e($row['nim']) ?> · <?= e($row['email']) ?>
                                    </small>
                                </td>
                                <td><?= e($row['kegiatan']) ?></td>
                                <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <span class="status-pill <?= strtolower($row['status']) ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="status-form">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <select name="status">
                                            <?php foreach (['Menunggu', 'Diterima', 'Ditolak'] as $statusOption): ?>
                                                <option <?= $statusOption === $row['status'] ? 'selected' : '' ?>>
                                                    <?= e($statusOption) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-small btn-primary">Simpan</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="5" class="empty">Belum ada peserta.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
