<?php

require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $nama === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $nim === ''
        || strlen($password) < 8
    ) {
        $error = 'Lengkapi seluruh data. Password minimal 8 karakter.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id FROM users WHERE email = ? OR nim = ?'
        );
        $statement->execute([$email, $nim]);

        if ($statement->fetch()) {
            $error = 'Email atau NIM sudah terdaftar.';
        } else {
            $statement = $pdo->prepare(
                "INSERT INTO users (nama, email, nim, password, role)
                VALUES (?, ?, ?, ?, 'mahasiswa')"
            );
            $statement->execute([
                $nama,
                $email,
                $nim,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            flash('Akun berhasil dibuat. Silakan login.');
            header('Location: login.php');
            exit;
        }
    }
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar — EVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <a class="back-link" href="../index.php">← Kembali ke beranda</a>

    <main class="auth-card">
        <a class="brand" href="../index.php">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <span class="eyebrow">JOIN THE COMMUNITY</span>
        <h1>Buat akun mahasiswa</h1>
        <p class="muted">Daftar untuk menemukan dan mengikuti kegiatan kampus.</p>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label>
                Nama lengkap
                <input
                    name="nama"
                    required
                    value="<?= e($_POST['nama'] ?? '') ?>"
                >
            </label>
            <label>
                NIM
                <input
                    name="nim"
                    required
                    value="<?= e($_POST['nim'] ?? '') ?>"
                >
            </label>
            <label>
                Email
                <input
                    type="email"
                    name="email"
                    required
                    value="<?= e($_POST['email'] ?? '') ?>"
                >
            </label>
            <label>
                Password
                <input type="password" name="password" minlength="8" required>
            </label>
            <button class="btn btn-primary btn-block">Daftar sekarang →</button>
        </form>

        <p class="auth-switch">
            Sudah punya akun? <a href="login.php">Masuk</a>
        </p>
    </main>
</body>
</html>
