<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSession();
if (isLoggedIn()) {
    redirect(APP_URL);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email && $password) {
        if (login($email, $password)) {
            redirect(APP_URL);
        } else {
            $error = 'Email yoki parol noto\'g\'ri.';
        }
    } else {
        $error = 'Barcha maydonlarni to\'ldiring.';
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kirish — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-logo">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
            <line x1="16" y1="13" x2="8" y2="13"/>
            <line x1="16" y1="17" x2="8" y2="17"/>
            <polyline points="10 9 9 9 8 9"/>
        </svg>
        <h1><?= APP_NAME ?></h1>
        <p>Tizimga kirish</p>
    </div>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" class="auth-form">
        <div class="form-group">
            <label>Email manzil</label>
            <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"
                   placeholder="email@example.com" required autofocus>
        </div>
        <div class="form-group">
            <label>Parol</label>
            <input type="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Kirish</button>
    </form>
    <p class="auth-link">Akkaunt yo'qmi? <a href="<?= APP_URL ?>/auth/register.php">Ro'yxatdan o'tish</a></p>
</div>
</body>
</html>
