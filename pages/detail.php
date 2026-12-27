<?php

require_once __DIR__ . '/../config/koneksi.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$statement = $pdo->prepare(
    "SELECT e.*, c.nama kategori,
        (
            SELECT COUNT(*)
            FROM pendaftaran p
            WHERE p.kegiatan_id = e.id
                AND p.status IN ('Menunggu', 'Diterima')
        ) terdaftar
    FROM kegiatan e
    JOIN kategori c ON c.id = e.kategori_id
    WHERE e.id = ?"
);
$statement->execute([$id]);
$event = $statement->fetch();

if (!$event) {
    http_response_code(404);
    exit('Kegiatan tidak ditemukan.');
}

$statement = $pdo->prepare(
    'SELECT * FROM pendaftaran WHERE kegiatan_id = ? AND user_id = ?'
);
$statement->execute([$id, $_SESSION['user_id']]);
$registration = $statement->fetch();

$slotsLeft = max(0, $event['kuota'] - $event['terdaftar']);
$quotaPercentage = $event['kuota'] > 0
    ? min(100, ($event['terdaftar'] / $event['kuota']) * 100)
    : 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['daftar'])) {
    if ($_SESSION['role'] !== 'mahasiswa') {
        $error = 'Admin tidak dapat mendaftar sebagai peserta.';
    } elseif ($registration) {
        $error = 'Anda sudah memiliki data pendaftaran kegiatan ini.';
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the event row so simultaneous registrations cannot exceed the quota.
            $lock = $pdo->prepare(
                'SELECT status, tanggal, kuota FROM kegiatan WHERE id = ? FOR UPDATE'
            );
            $lock->execute([$id]);
            $currentEvent = $lock->fetch();

            if (
                !$currentEvent
                || $currentEvent['status'] !== 'Aktif'
                || $currentEvent['tanggal'] < date('Y-m-d')
            ) {
                $pdo->rollBack();
                $error = 'Pendaftaran kegiatan sudah tidak tersedia.';
            } else {
                $count = $pdo->prepare(
                    "SELECT COUNT(*)
                    FROM pendaftaran
                    WHERE kegiatan_id = ?
                        AND status IN ('Menunggu', 'Diterima')"
                );
                $count->execute([$id]);
                $registeredCount = (int) $count->fetchColumn();

                if ($registeredCount >= (int) $currentEvent['kuota']) {
                    $pdo->rollBack();
                    $error = 'Maaf, kuota kegiatan sudah penuh.';
                } else {
                    $insert = $pdo->prepare(
                        "INSERT INTO pendaftaran (user_id, kegiatan_id, status)
                        VALUES (?, ?, 'Menunggu')"
                    );
                    $insert->execute([$_SESSION['user_id'], $id]);
                    $pdo->commit();

                    flash('Pendaftaran berhasil dikirim. Tunggu konfirmasi panitia.');
                    header('Location: detail.php?id=' . $id);
                    exit;
                }
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Pendaftaran tidak dapat diproses. Pastikan Anda belum terdaftar pada kegiatan ini.';
        }
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['batal'])
    && $registration
    && $registration['status'] === 'Menunggu'
) {
    $statement = $pdo->prepare(
        'DELETE FROM pendaftaran WHERE id = ? AND user_id = ?'
    );
    $statement->execute([$registration['id'], $_SESSION['user_id']]);

    flash('Pendaftaran berhasil dibatalkan.');
    header('Location: detail.php?id=' . $id);
    exit;
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($event['judul']) ?> — EVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="app-body">
    <main class="app-main detail-layout">
        <a
            class="back-link"
            href="<?= $_SESSION['role'] === 'admin' ? 'dashboard.php' : 'jelajah.php' ?>"
        >
            ← Kembali
        </a>

        <?php show_flash(); ?>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="detail-columns">
            <section class="panel event-detail">
                <?php if ($event['poster']): ?>
                    <img
                        class="detail-poster"
                        src="../assets/uploads/<?= e($event['poster']) ?>"
                        alt="<?= e($event['judul']) ?>"
                    >
                <?php else: ?>
                    <div class="detail-poster poster-placeholder">
                        <span><?= e(strtoupper(substr($event['kategori'], 0, 2))) ?></span>
                        <b><?= e($event['kategori']) ?></b>
                    </div>
                <?php endif; ?>

                <span class="eyebrow">
                    <?= e($event['kategori']) ?> · <?= e($event['status']) ?>
                </span>
                <h1><?= e($event['judul']) ?></h1>
                <p class="detail-text"><?= nl2br(e($event['deskripsi'])) ?></p>
                <h3>Informasi kegiatan</h3>

                <div class="detail-meta">
                    <div>
                        <small>Tanggal</small>
                        <b><?= date('d F Y', strtotime($event['tanggal'])) ?></b>
                    </div>
                    <div>
                        <small>Waktu</small>
                        <b><?= date('H:i', strtotime($event['waktu'])) ?> WIB</b>
                    </div>
                    <div>
                        <small>Lokasi</small>
                        <b><?= e($event['lokasi']) ?></b>
                    </div>
                </div>
            </section>

            <aside class="panel register-box">
                <span class="eyebrow">REGISTRATION</span>
                <h2>Ikuti kegiatan ini</h2>
                <div class="quota">
                    <strong><?= $slotsLeft ?></strong>
                    <span>slot tersisa dari <?= e($event['kuota']) ?> kuota</span>
                </div>
                <div class="quota-track">
                    <i style="width: <?= $quotaPercentage ?>%"></i>
                </div>

                <?php if ($registration): ?>
                    <p class="muted">Status pendaftaran Anda:</p>
                    <span class="status-pill <?= strtolower($registration['status']) ?>">
                        <?= e($registration['status']) ?>
                    </span>

                    <?php if ($registration['status'] === 'Menunggu'): ?>
                        <form method="post" onsubmit="return confirm('Batalkan pendaftaran ini?')">
                            <button class="btn btn-outline btn-block" name="batal">
                                Batalkan pendaftaran
                            </button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($_SESSION['role'] === 'mahasiswa'): ?>
                    <form method="post">
                        <button
                            class="btn btn-primary btn-block"
                            name="daftar"
                            <?= $slotsLeft <= 0 || $event['status'] !== 'Aktif' ? 'disabled' : '' ?>
                        >
                            Daftar kegiatan →
                        </button>
                    </form>
                <?php else: ?>
                    <p class="muted">
                        Admin dapat mengelola peserta melalui menu Data Peserta.
                    </p>
                <?php endif; ?>
            </aside>
        </div>
    </main>
</body>
</html>
