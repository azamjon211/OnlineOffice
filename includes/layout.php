<?php
function renderHeader(string $title = '', bool $editorPage = false): void {
    require_once __DIR__ . '/../config/database.php';
    $user = currentUser();
    $pageTitle = $title ? $title . ' — ' . APP_NAME : APP_NAME;
    $localQuillCss = file_exists(__DIR__ . '/../assets/css/quill.snow.css');
    $localQuillJs  = file_exists(__DIR__ . '/../assets/js/quill.min.js');
    $quillCssUrl   = $localQuillCss ? APP_URL . '/assets/css/quill.snow.css' : 'https://cdn.quilljs.com/1.3.7/quill.snow.css';
    $quillJsUrl    = $localQuillJs  ? APP_URL . '/assets/js/quill.min.js'    : 'https://cdn.quilljs.com/1.3.7/quill.min.js';
?><!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link href="<?= $quillCssUrl ?>" rel="stylesheet" onerror="console.warn('Quill CSS yuklanmadi')">
<?php if ($editorPage): ?>
<script src="<?= $quillJsUrl ?>" onerror="window.__quillFailed=true"></script>
<?php if (!$localQuillJs): ?>
<script>if(window.__quillFailed){document.write('<div style="position:fixed;top:0;left:0;right:0;background:#dc2626;color:#fff;padding:12px;text-align:center;z-index:9999">Quill.js yuklanmadi — internet aloqasini tekshiring yoki setup.php ni ishga tushiring.<\/div>');}</script>
<?php endif; ?>
<?php endif; ?>
</head>
<body>
<nav class="navbar">
    <a href="<?= APP_URL ?>" class="navbar-brand">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
            <line x1="16" y1="13" x2="8" y2="13"/>
            <line x1="16" y1="17" x2="8" y2="17"/>
            <polyline points="10 9 9 9 8 9"/>
        </svg>
        <?= APP_NAME ?>
    </a>
    <div class="navbar-menu">
        <a href="<?= APP_URL ?>" class="nav-link">Bosh sahifa</a>
        <a href="<?= APP_URL ?>/documents" class="nav-link">Hujjatlar</a>
        <a href="<?= APP_URL ?>/templates" class="nav-link">Shablonlar</a>
        <a href="<?= APP_URL ?>/documents/titles.php" class="nav-link">Sarlavhalar</a>
    </div>
    <div class="navbar-user">
        <span class="user-name"><?= e($user['name'] ?? '') ?></span>
        <a href="<?= APP_URL ?>/auth/logout.php" class="btn btn-sm btn-outline">Chiqish</a>
    </div>
</nav>
<main class="main-content">
<?php
}

function renderFooter(bool $editorPage = false): void {
?>
</main>
<footer class="footer">
    <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Barcha huquqlar himoyalangan.</p>
</footer>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
<?php
}
