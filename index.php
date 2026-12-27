<?php

require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: pages/dashboard.php');
    exit;
}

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
    WHERE e.status = 'Aktif'
        AND e.tanggal >= CURDATE()
    ORDER BY e.tanggal ASC
    LIMIT 6"
)->fetchAll();

$total = $pdo->query(
    "SELECT COUNT(*)
    FROM kegiatan
    WHERE status = 'Aktif'"
)->fetchColumn();

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EVENTRA — Campus Events</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <nav>
            <a href="#kegiatan">Jelajahi</a>
            <a href="#tentang">Tentang</a>
            <a class="btn btn-ghost" href="auth/login.php">Masuk</a>
            <a class="btn btn-primary" href="auth/register.php">Daftar Sekarang</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <div class="hero-copy">
                <span class="eyebrow"><i></i> YOUR CAMPUS, YOUR MOMENT</span>
                <h1>Temukan kegiatan.<br><em>Ciptakan pengalaman.</em></h1>
                <p>
                    Jelajahi seminar, workshop, kompetisi, dan berbagai kegiatan kampus.
                    Daftar dengan mudah dan jadilah bagian dari pengalaman baru.
                </p>
                <div class="hero-actions">
                    <a class="btn btn-primary btn-lg" href="auth/register.php">
                        Jelajahi Kegiatan <b>↗</b>
                    </a>
                    <a class="plain-link" href="#kegiatan">Lihat kegiatan mendatang</a>
                </div>
                <div class="hero-note">
                    <span class="people">● ● ●</span>
                    <span>Tempat untuk belajar, bertemu, dan bertumbuh.</span>
                </div>
            </div>

            <div class="hero-art">
                <div class="art-glow"></div>
                <div class="event-ticket">
                    <div class="ticket-top">
                        <span>FEATURED CAMPUS EVENT</span>
                        <span class="live-dot">● OPEN</span>
                    </div>
                    <div class="ticket-photo">
                        <div class="photo-overlay">
                            <span class="tag">CREATIVE • LEARNING</span>
                            <h2>Ideas Into<br>Impact.</h2>
                            <p>Connect. Create. Collaborate.</p>
                        </div>
                    </div>
                    <div class="ticket-bottom">
                        <div>
                            <small>UPCOMING EXPERIENCE</small>
                            <strong>Campus Creative Week</strong>
                        </div>
                        <span class="arrow-round">↗</span>
                    </div>
                </div>
                <div class="floating-chip">
                    <b>✦</b>
                    <span>
                        <strong>Discover more</strong>
                        <small>Find your next experience</small>
                    </span>
                </div>
            </div>
        </section>

        <section class="quick-stats">
            <div>
                <strong><?= number_format((int) $total) ?></strong>
                <span>Kegiatan aktif</span>
            </div>
            <div>
                <strong>24/7</strong>
                <span>Akses pendaftaran</span>
            </div>
            <div>
                <strong>100%</strong>
                <span>Online & praktis</span>
            </div>
        </section>

        <section id="kegiatan" class="section">
            <div class="section-title">
                <div>
                    <span class="eyebrow">FIND YOUR NEXT EXPERIENCE</span>
                    <h2>Kegiatan pilihan</h2>
                    <p>Temukan kegiatan menarik dan daftarkan dirimu.</p>
                </div>
                <a class="plain-link" href="auth/login.php">Lihat semua kegiatan ↗</a>
            </div>

            <div class="event-grid">
                <?php foreach ($events as $ev): ?>
                    <?php
                    $sisa = max(0, (int) $ev['kuota'] - (int) $ev['terdaftar']);
                    ?>
                    <article class="event-card">
                        <div class="event-cover">
                            <?php if ($ev['poster']): ?>
                                <img
                                    src="assets/uploads/<?= e($ev['poster']) ?>"
                                    alt="<?= e($ev['judul']) ?>"
                                >
                            <?php else: ?>
                                <div class="poster-placeholder">
                                    <span><?= e(strtoupper(substr($ev['kategori'], 0, 2))) ?></span>
                                    <b><?= e($ev['kategori']) ?></b>
                                </div>
                            <?php endif; ?>
                            <span class="cover-label"><?= e($ev['kategori']) ?></span>
                        </div>

                        <div class="event-content">
                            <div class="event-date">
                                <?= date('d M Y', strtotime($ev['tanggal'])) ?>
                                ·
                                <?= date('H:i', strtotime($ev['waktu'])) ?> WIB
                            </div>
                            <h3><?= e($ev['judul']) ?></h3>
                            <p><?= e(mb_strimwidth($ev['deskripsi'], 0, 105, '...')) ?></p>
                            <div class="event-foot">
                                <span>◉ <?= $sisa ?> slot tersisa</span>
                                <a href="auth/login.php">Detail ↗</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if (!$events): ?>
                    <div class="empty-state">
                        Belum ada kegiatan aktif. Silakan kunjungi kembali nanti.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section id="tentang" class="about-section">
            <div>
                <span class="eyebrow">ONE PLATFORM, MANY POSSIBILITIES</span>
                <h2>Lebih mudah untuk<br>terlibat dan berkembang.</h2>
            </div>
            <div class="about-points">
                <p>
                    EVENTRA menyatukan informasi kegiatan kampus dalam satu platform.
                    Mahasiswa dapat menemukan kegiatan, mendaftar, dan memantau status
                    keikutsertaan tanpa proses yang rumit.
                </p>
                <div class="point-row">
                    <span>01</span>
                    <div>
                        <b>Temukan kegiatan</b>
                        <small>Jelajahi agenda sesuai minat dan kategori.</small>
                    </div>
                </div>
                <div class="point-row">
                    <span>02</span>
                    <div>
                        <b>Daftar dengan mudah</b>
                        <small>Isi pendaftaran secara online dalam beberapa langkah.</small>
                    </div>
                </div>
                <div class="point-row">
                    <span>03</span>
                    <div>
                        <b>Pantau status</b>
                        <small>Ketahui status pendaftaran dan informasi kegiatan.</small>
                    </div>
                </div>
            </div>
        </section>

        <section class="bottom-cta">
            <div>
                <span class="eyebrow">READY TO JOIN?</span>
                <h2>Pengalaman kampusmu<br>dimulai dari sini.</h2>
            </div>
            <a class="btn btn-white btn-lg" href="auth/register.php">Buat akun gratis ↗</a>
        </section>
    </main>

    <footer class="footer">
        <a class="brand" href="#">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <span>© <?= date('Y') ?> EVENTRA · Proyek Pemrograman Web Dasar</span>
    </footer>
</body>
</html>
