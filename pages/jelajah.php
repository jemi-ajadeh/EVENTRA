<?php

require_once __DIR__ . '/../config/koneksi.php';
require_login();

$categories = $pdo->query('SELECT * FROM kategori ORDER BY nama')->fetchAll();

$sql = "SELECT e.*, c.nama kategori,
        (
            SELECT COUNT(*)
            FROM pendaftaran p
            WHERE p.kegiatan_id = e.id
                AND p.status IN ('Menunggu', 'Diterima')
        ) terdaftar
    FROM kegiatan e
    JOIN kategori c ON c.id = e.kategori_id
    WHERE e.status = 'Aktif'
        AND e.tanggal >= CURDATE()";
$params = [];

if (!empty($_GET['q'])) {
    $sql .= ' AND (e.judul LIKE ? OR e.deskripsi LIKE ?)';
    $search = '%' . $_GET['q'] . '%';
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['kategori'])) {
    $sql .= ' AND e.kategori_id = ?';
    $params[] = (int) $_GET['kategori'];
}

$sql .= ' ORDER BY e.tanggal';
$statement = $pdo->prepare($sql);
$statement->execute($params);
$events = $statement->fetchAll();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jelajahi — EVENTRA</title>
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
        <a class="side-link active" href="jelajah.php">⌕ <span>Jelajahi Kegiatan</span></a>
        <a class="side-link" href="pendaftaran.php">▣ <span>Pendaftaran Saya</span></a>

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
                <span class="eyebrow">EXPLORE CAMPUS</span>
                <h1>Temukan kegiatanmu</h1>
                <p class="muted">Pilih pengalaman baru yang sesuai minatmu.</p>
            </div>
        </header>

        <form class="filter-bar" method="get">
            <input
                name="q"
                placeholder="Cari nama kegiatan..."
                value="<?= e($_GET['q'] ?? '') ?>"
            >
            <select name="kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= $category['id'] ?>"
                        <?= ($_GET['kategori'] ?? '') == $category['id'] ? 'selected' : '' ?>
                    >
                        <?= e($category['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary">Cari</button>
        </form>

        <div class="event-grid">
            <?php foreach ($events as $event): ?>
                <?php
                $left = max(0, $event['kuota'] - $event['terdaftar']);
                ?>
                <article class="event-card">
                    <div class="event-cover">
                        <?php if ($event['poster']): ?>
                            <img
                                src="../assets/uploads/<?= e($event['poster']) ?>"
                                alt="<?= e($event['judul']) ?>"
                            >
                        <?php else: ?>
                            <div class="poster-placeholder">
                                <span><?= e(strtoupper(substr($event['kategori'], 0, 2))) ?></span>
                                <b><?= e($event['kategori']) ?></b>
                            </div>
                        <?php endif; ?>
                        <span class="cover-label"><?= e($event['kategori']) ?></span>
                    </div>

                    <div class="event-content">
                        <div class="event-date">
                            <?= date('d M Y', strtotime($event['tanggal'])) ?>
                            ·
                            <?= date('H:i', strtotime($event['waktu'])) ?>
                        </div>
                        <h3><?= e($event['judul']) ?></h3>
                        <p><?= e(mb_strimwidth($event['deskripsi'], 0, 105, '...')) ?></p>
                        <div class="event-foot">
                            <span>◉ <?= $left ?> slot tersedia</span>
                            <a href="detail.php?id=<?= $event['id'] ?>">Lihat detail →</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if (!$events): ?>
                <div class="empty-state">Tidak ada kegiatan yang sesuai pencarian.</div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
