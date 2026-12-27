<?php

require_once __DIR__ . '/../config/koneksi.php';
require_login();

$admin = $_SESSION['role'] === 'admin';

if ($admin) {
    $stats = $pdo->query(
        "SELECT COUNT(*) total,
            SUM(status = 'Menunggu') menunggu,
            SUM(status = 'Diterima') diterima,
            SUM(status = 'Ditolak') ditolak
        FROM pendaftaran"
    )->fetch();

    $events = $pdo->query(
        "SELECT e.*, c.nama kategori,
            (
                SELECT COUNT(*)
                FROM pendaftaran p
                WHERE p.kegiatan_id = e.id
                    AND p.status IN ('Menunggu', 'Diterima')
            ) terdaftar
        FROM kegiatan e
        JOIN kategori c ON c.id = e.kategori_id
        ORDER BY e.tanggal DESC
        LIMIT 5"
    )->fetchAll();
} else {
    $statement = $pdo->prepare(
        "SELECT COUNT(*) total,
            SUM(status = 'Menunggu') menunggu,
            SUM(status = 'Diterima') diterima,
            SUM(status = 'Ditolak') ditolak
        FROM pendaftaran
        WHERE user_id = ?"
    );
    $statement->execute([$_SESSION['user_id']]);
    $stats = $statement->fetch();

    $statement = $pdo->prepare(
        'SELECT p.status status_daftar, e.*, c.nama kategori
        FROM pendaftaran p
        JOIN kegiatan e ON e.id = p.kegiatan_id
        JOIN kategori c ON c.id = e.kategori_id
        WHERE p.user_id = ?
        ORDER BY p.created_at DESC'
    );
    $statement->execute([$_SESSION['user_id']]);
    $registrations = $statement->fetchAll();
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard — EVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app-body">
    <aside class="sidebar">
        <a class="brand" href="../index.php">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <div class="side-label">WORKSPACE</div>
        <a class="side-link active" href="dashboard.php">▦ <span>Dashboard</span></a>

        <?php if ($admin): ?>
            <a class="side-link" href="kegiatan.php">✦ <span>Kelola Kegiatan</span></a>
            <a class="side-link" href="kategori.php">▤ <span>Kategori</span></a>
            <a class="side-link" href="peserta.php">♙ <span>Data Peserta</span></a>
        <?php else: ?>
            <a class="side-link" href="jelajah.php">⌕ <span>Jelajahi Kegiatan</span></a>
            <a class="side-link" href="pendaftaran.php">▣ <span>Pendaftaran Saya</span></a>
        <?php endif; ?>

        <div class="side-bottom">
            <div class="user-mini">
                <div class="user-avatar">
                    <?= e(strtoupper(substr($_SESSION['nama'], 0, 1))) ?>
                </div>
                <div>
                    <b><?= e($_SESSION['nama']) ?></b>
                    <small><?= e(ucfirst($_SESSION['role'])) ?></small>
                </div>
            </div>
            <a class="side-link" href="../auth/logout.php">↪ <span>Keluar</span></a>
        </div>
    </aside>

    <main class="app-main">
        <header class="topbar">
            <div>
                <span class="eyebrow">EVENTRA / DASHBOARD</span>
                <h1>Halo, <?= e(explode(' ', $_SESSION['nama'])[0]) ?> 👋</h1>
                <p class="muted">
                    <?= $admin
                        ? 'Pantau kegiatan dan pendaftaran peserta.'
                        : 'Temukan kegiatan baru dan pantau pendaftaranmu.' ?>
                </p>
            </div>
            <span class="date-pill"><?= date('d M Y') ?></span>
        </header>

        <?php show_flash(); ?>

        <section class="stat-grid">
            <article class="stat-card">
                <span>Total pendaftaran</span>
                <strong><?= (int) ($stats['total'] ?? 0) ?></strong>
                <small>Data tercatat</small>
            </article>
            <article class="stat-card">
                <span>Menunggu</span>
                <strong><?= (int) ($stats['menunggu'] ?? 0) ?></strong>
                <small class="status pending">● Menunggu</small>
            </article>
            <article class="stat-card">
                <span>Diterima</span>
                <strong><?= (int) ($stats['diterima'] ?? 0) ?></strong>
                <small class="status done">● Diterima</small>
            </article>
            <article class="stat-card">
                <span>Ditolak</span>
                <strong><?= (int) ($stats['ditolak'] ?? 0) ?></strong>
                <small class="status rejected">● Ditolak</small>
            </article>
        </section>

        <?php if ($admin): ?>
            <section class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Kegiatan terbaru</h2>
                        <p class="muted">Ringkasan kegiatan yang dikelola.</p>
                    </div>
                    <a class="btn btn-primary" href="kegiatan.php">＋ Tambah kegiatan</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama kegiatan</th>
                                <th>Kategori</th>
                                <th>Tanggal</th>
                                <th>Peserta / Kuota</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <tr>
                                    <td><b><?= e($event['judul']) ?></b></td>
                                    <td><?= e($event['kategori']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($event['tanggal'])) ?></td>
                                    <td><?= $event['terdaftar'] ?> / <?= $event['kuota'] ?></td>
                                    <td><?= e($event['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="quick-links">
                <a href="kegiatan.php">Kelola kegiatan →</a>
                <a href="peserta.php">Lihat seluruh peserta →</a>
                <a href="kategori.php">Kelola kategori →</a>
            </div>
        <?php else: ?>
            <section class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Pendaftaran terbaru</h2>
                        <p class="muted">Status keikutsertaan kegiatan Anda.</p>
                    </div>
                    <a class="btn btn-primary" href="jelajah.php">＋ Cari kegiatan</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Tanggal</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $registration): ?>
                                <tr>
                                    <td><b><?= e($registration['judul']) ?></b></td>
                                    <td><?= date('d/m/Y', strtotime($registration['tanggal'])) ?></td>
                                    <td><?= e($registration['lokasi']) ?></td>
                                    <td>
                                        <span class="status-pill <?= strtolower($registration['status_daftar']) ?>">
                                            <?= e($registration['status_daftar']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a
                                            class="table-action"
                                            href="detail.php?id=<?= $registration['id'] ?>"
                                        >
                                            Detail →
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$registrations): ?>
                                <tr>
                                    <td colspan="5" class="empty">
                                        Anda belum mendaftar kegiatan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>

        <p class="app-footer">EVENTRA · Campus Event Management System</p>
    </main>
</body>
</html>
