<?php

require_once __DIR__ . '/../config/koneksi.php';
require_login();

$statement = $pdo->prepare(
    'SELECT p.*, e.judul, e.tanggal, e.waktu, e.lokasi
    FROM pendaftaran p
    JOIN kegiatan e ON e.id = p.kegiatan_id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC'
);
$statement->execute([$_SESSION['user_id']]);
$rows = $statement->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pendaftaran Saya — EVENTRA</title>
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
        <a class="side-link" href="jelajah.php">⌕ <span>Jelajahi Kegiatan</span></a>
        <a class="side-link active" href="pendaftaran.php">▣ <span>Pendaftaran Saya</span></a>

        <div class="side-bottom">
            <div class="user-mini">
                <div class="user-avatar">
                    <?= e(strtoupper(substr($_SESSION['nama'], 0, 1))) ?>
                </div>
                <div>
                    <b><?= e($_SESSION['nama']) ?></b>
                    <small>Mahasiswa</small>
                </div>
            </div>
            <a class="side-link" href="../auth/logout.php">↪ <span>Keluar</span></a>
        </div>
    </aside>

    <main class="app-main">
        <header class="topbar">
            <div>
                <span class="eyebrow">MY ACTIVITIES</span>
                <h1>Pendaftaran saya</h1>
                <p class="muted">
                    Pantau status keikutsertaan seluruh kegiatan yang Anda ikuti.
                </p>
            </div>
        </header>

        <section class="panel">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kegiatan</th>
                            <th>Tanggal</th>
                            <th>Lokasi</th>
                            <th>Tanggal daftar</th>
                            <th>Status</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><b><?= e($row['judul']) ?></b></td>
                                <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                <td><?= e($row['lokasi']) ?></td>
                                <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <span class="status-pill <?= strtolower($row['status']) ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="table-action" href="detail.php?id=<?= $row['kegiatan_id'] ?>">
                                        Lihat →
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="6" class="empty">Belum ada pendaftaran.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
