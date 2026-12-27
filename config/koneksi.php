<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'eventra_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Koneksi database gagal. Aktifkan MySQL dan impor database.sql terlebih dahulu.');
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function require_login()
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

function require_admin()
{
    require_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses khusus admin.');
    }
}

function flash($message, $type = 'success')
{
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function show_flash()
{
    if (!isset($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];

    echo '<div class="alert ' . e($flash['type']) . '">'
        . e($flash['message'])
        . '</div>';

    unset($_SESSION['flash']);
}

function upload_image($field = 'poster')
{
    if (empty($_FILES[$field]['name'])) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload gambar gagal.');
    }

    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Ukuran gambar maksimal 2 MB.');
    }

    $info = getimagesize($_FILES[$field]['tmp_name']);

    if (!$info) {
        throw new RuntimeException('File harus berupa gambar.');
    }

    $types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $mime = $info['mime'];

    if (!isset($types[$mime])) {
        throw new RuntimeException('Format yang diterima JPG, PNG, atau WEBP.');
    }

    $name = bin2hex(random_bytes(12)) . '.' . $types[$mime];
    $dir = __DIR__ . '/../assets/uploads/';

    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . $name)) {
        throw new RuntimeException('Gagal menyimpan gambar.');
    }

    return $name;
}
