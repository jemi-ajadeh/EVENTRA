<?php

require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $statement = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];

        header('Location: ../pages/dashboard.php');
        exit;
    }

    $error = 'Email atau password salah.';
}

?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — EVENTRA</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <a class="back-link" href="../index.php">← Kembali ke beranda</a>

    <main class="auth-card">
        <a class="brand" href="../index.php">
            <span class="brand-icon">E</span>
            <span>EVENTRA<small>CAMPUS EVENT PLATFORM</small></span>
        </a>
        <span class="eyebrow">WELCOME BACK</span>
        <h1>Masuk ke EVENTRA</h1>
        <p class="muted">Lanjutkan perjalanan kegiatan kampusmu.</p>

        <?php show_flash(); ?>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label>
                Email
                <input type="email" name="email" required>
            </label>
            <label>
                Password
                <input type="password" name="password" required>
            </label>
            <button class="btn btn-primary btn-block">Masuk →</button>
        </form>

        <p class="auth-switch">
            Belum punya akun? <a href="register.php">Daftar sekarang</a>
        </p>
        <div class="demo-hint">
            Admin demo: admin@eventra.local · Password: password
        </div>
    </main>
</body>
</html>
