<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSession();
if (isLoggedIn()) redirect(APP_URL);

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'Barcha majburiy maydonlarni to\'ldiring.';
    } elseif ($password !== $confirm) {
        $error = 'Parollar mos kelmadi.';
    } elseif (strlen($password) < 6) {
        $error = 'Parol kamida 6 ta belgidan iborat bo\'lishi kerak.';
    } else {
        if (register($name, $email, $password, $position)) {
            login($email, $password);
            redirect(APP_URL);
        } else {
            $error = 'Bu email allaqachon ro\'yxatdan o\'tgan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ro'yxatdan o'tish — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-logo">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
            <line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
        <h1><?= APP_NAME ?></h1>
        <p>Yangi akkaunt yaratish</p>
    </div>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" class="auth-form">
        <div class="form-group">
            <label>Ism Familiya <span class="required">*</span></label>
            <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>"
                   placeholder="Alisher Navoiy" required autofocus>
        </div>
        <div class="form-group">
            <label>Lavozim</label>
            <input type="text" name="position" value="<?= e($_POST['position'] ?? '') ?>"
                   placeholder="Menejer, Direktor...">
        </div>
        <div class="form-group">
            <label>Email manzil <span class="required">*</span></label>
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"
                   placeholder="email@example.com" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Parol <span class="required">*</span></label>
                <input type="password" name="password" placeholder="Min. 6 belgi" required>
            </div>
            <div class="form-group">
                <label>Parolni tasdiqlang <span class="required">*</span></label>
                <input type="password" name="confirm" placeholder="Takrorlang" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Ro'yxatdan o'tish</button>
    </form>
    <p class="auth-link">Akkaunt bormi? <a href="<?= APP_URL ?>/auth/login.php">Kirish</a></p>
</div>
</body>
</html>
