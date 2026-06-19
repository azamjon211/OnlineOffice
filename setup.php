<?php
require_once __DIR__ . '/config/database.php';

// Connect without DB name first to create it
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET,
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
} catch (PDOException $e) {
    die("Ulanib bo'lmadi: " . $e->getMessage());
}

$tables = [
"CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(255) NOT NULL,
    `email`      VARCHAR(255) UNIQUE NOT NULL,
    `password`   VARCHAR(255) NOT NULL,
    `position`   VARCHAR(255) DEFAULT '',
    `role`       ENUM('admin','user') DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

"CREATE TABLE IF NOT EXISTS `templates` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `content`     LONGTEXT NOT NULL,
    `created_by`  INT DEFAULT NULL,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

"CREATE TABLE IF NOT EXISTS `documents` (
    `id`              INT AUTO_INCREMENT PRIMARY KEY,
    `template_id`     INT DEFAULT NULL,
    `title`           VARCHAR(255) NOT NULL,
    `content`         LONGTEXT NOT NULL,
    `document_number` VARCHAR(100) DEFAULT '',
    `created_by`      INT DEFAULT NULL,
    `status`          ENUM('draft','pending','signed','rejected') DEFAULT 'draft',
    `token`           VARCHAR(64) UNIQUE NOT NULL,
    `signed_at`       TIMESTAMP NULL DEFAULT NULL,
    `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`template_id`) REFERENCES `templates`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

"CREATE TABLE IF NOT EXISTS `document_signers` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `document_id` INT NOT NULL,
    `user_id`     INT NOT NULL,
    `sign_order`  INT DEFAULT 0,
    `status`      ENUM('pending','signed','rejected') DEFAULT 'pending',
    `sign_token`  VARCHAR(64) UNIQUE DEFAULT NULL,
    `signed_at`   TIMESTAMP NULL DEFAULT NULL,
    `comment`     TEXT DEFAULT NULL,
    FOREIGN KEY (`document_id`) REFERENCES `documents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

$errors = [];
foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        $errors[] = $e->getMessage();
    }
}

// Insert default admin if not exists
$check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($check == 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (name, email, password, position, role) VALUES ('Administrator', 'admin@office.uz', '$hash', 'Direktor', 'admin')");
}

// Download CDN assets locally for offline use
$assetsToGet = [
    'assets/js/quill.min.js'    => 'https://cdn.quilljs.com/1.3.7/quill.min.js',
    'assets/css/quill.snow.css' => 'https://cdn.quilljs.com/1.3.7/quill.snow.css',
    'assets/js/qrcode.min.js'   => 'https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js',
];
$assetStatus = [];
foreach ($assetsToGet as $rel => $url) {
    $path = __DIR__ . '/' . $rel;
    if (file_exists($path) && filesize($path) > 1000) {
        $assetStatus[$rel] = 'exists';
        continue;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 10, 'user_agent' => 'Mozilla/5.0']]);
    $content = @file_get_contents($url, false, $ctx);
    if ($content !== false && strlen($content) > 1000) {
        file_put_contents($path, $content);
        $assetStatus[$rel] = 'downloaded';
    } else {
        $assetStatus[$rel] = 'failed';
    }
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<title>O'rnatish — Online Office</title>
<style>
body{font-family:sans-serif;max-width:600px;margin:60px auto;padding:20px;background:#f5f5f5}
.card{background:#fff;border-radius:12px;padding:30px;box-shadow:0 2px 12px rgba(0,0,0,.1)}
h1{color:#2563eb;margin-bottom:20px}
.success{color:#16a34a;background:#dcfce7;padding:12px;border-radius:8px;margin:8px 0}
.error{color:#dc2626;background:#fee2e2;padding:12px;border-radius:8px;margin:8px 0}
.btn{display:inline-block;margin-top:20px;padding:12px 24px;background:#2563eb;color:#fff;text-decoration:none;border-radius:8px}
.cred{background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;padding:16px;margin-top:16px}
.cred code{font-size:15px;color:#0369a1}
</style>
</head>
<body>
<div class="card">
    <h1>Online Office — O'rnatish</h1>
    <?php if (empty($errors)): ?>
        <div class="success">✓ Ma'lumotlar bazasi muvaffaqiyatli yaratildi!</div>
        <div class="success">✓ Jadvallar yaratildi!</div>
        <div class="success">✓ Administrator akkaunt tayyor!</div>
        <?php foreach ($assetStatus as $rel => $st): ?>
            <?php if ($st === 'downloaded'): ?>
            <div class="success">✓ <?= htmlspecialchars($rel) ?> — yuklandi (mahalliy nusxa)</div>
            <?php elseif ($st === 'exists'): ?>
            <div class="success">✓ <?= htmlspecialchars($rel) ?> — mavjud</div>
            <?php else: ?>
            <div class="error">⚠ <?= htmlspecialchars($rel) ?> — yuklab bo'lmadi (CDN ishlatiladi)</div>
            <?php endif; ?>
        <?php endforeach; ?>
        <div class="cred">
            <strong>Kirish ma'lumotlari:</strong><br>
            Email: <code>admin@office.uz</code><br>
            Parol: <code>admin123</code>
        </div>
        <a href="<?= APP_URL ?>/auth/login.php" class="btn">Tizimga kirish →</a>
    <?php else: ?>
        <div class="error">Xatoliklar yuz berdi:</div>
        <?php foreach ($errors as $err): ?>
            <div class="error"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
