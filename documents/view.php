<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

$token = trim($_GET['token'] ?? '');
if (!$token) {
    http_response_code(400);
    die('Noto\'g\'ri havola');
}

$db = getDB();
$stmt = $db->prepare(
    "SELECT d.*, u.name as author, u.position as author_position
     FROM documents d LEFT JOIN users u ON d.created_by = u.id
     WHERE d.token = ?"
);
$stmt->execute([$token]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
?>
<!DOCTYPE html>
<html lang="uz">
<head><meta charset="UTF-8"><title>Topilmadi</title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-card" style="text-align:center">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
    <h2>Hujjat topilmadi</h2>
    <p class="text-muted">Bu havola noto'g'ri yoki hujjat o'chirilgan.</p>
</div>
</body></html>
<?php exit; }

$signers = $db->prepare(
    "SELECT ds.*, u.name, u.position FROM document_signers ds
     JOIN users u ON ds.user_id = u.id
     WHERE ds.document_id = ? ORDER BY ds.sign_order"
);
$signers->execute([$doc['id']]);
$signers = $signers->fetchAll();
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($doc['title']) ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
</head>
<body class="view-body">

<div class="view-topbar">
    <div class="confirm-brand">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <?= APP_NAME ?>
    </div>
    <div class="view-topbar-info">
        <?= statusBadge($doc['status']) ?>
        <?php if ($doc['status'] === 'signed'): ?>
        <span class="verified-badge">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            Tasdiqlangan
        </span>
        <?php endif; ?>
    </div>
    <button onclick="window.print()" class="btn btn-outline btn-sm">Chop etish</button>
</div>

<div class="view-layout">
    <div class="view-doc">
        <div class="view-doc-header">
            <h1><?= e($doc['title']) ?></h1>
            <?php if ($doc['document_number']): ?>
            <p class="view-doc-number">№ <?= e($doc['document_number']) ?></p>
            <?php endif; ?>
        </div>
        <div class="ql-editor view-doc-body">
            <?= $doc['content'] ?>
        </div>
        <?php if (!empty($signers)): ?>
        <div class="view-signatures">
            <h3>Imzolar</h3>
            <div class="signatures-grid">
                <?php foreach ($signers as $signer): ?>
                <div class="signature-block <?= $signer['status'] === 'signed' ? 'signed' : ($signer['status'] === 'rejected' ? 'rejected' : 'pending') ?>">
                    <div class="signature-status">
                        <?php if ($signer['status'] === 'signed'): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                        <?php elseif ($signer['status'] === 'rejected'): ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        <?php else: ?>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ca8a04" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong><?= e($signer['name']) ?></strong>
                        <span class="text-muted text-sm"><?= e($signer['position'] ?? '') ?></span>
                        <?php if ($signer['signed_at']): ?>
                        <span class="text-sm text-muted"><?= date('d.m.Y H:i', strtotime($signer['signed_at'])) ?></span>
                        <?php endif; ?>
                        <?php if ($signer['comment']): ?>
                        <span class="text-sm" style="font-style:italic">"<?= e($signer['comment']) ?>"</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="view-sidebar">
        <div class="sidebar-card">
            <h3>Hujjat haqida</h3>
            <div class="doc-info-list">
                <div class="doc-info-item">
                    <span class="doc-info-label">Muallif</span>
                    <span><?= e($doc['author']) ?></span>
                </div>
                <?php if ($doc['author_position']): ?>
                <div class="doc-info-item">
                    <span class="doc-info-label">Lavozim</span>
                    <span><?= e($doc['author_position']) ?></span>
                </div>
                <?php endif; ?>
                <div class="doc-info-item">
                    <span class="doc-info-label">Yaratilgan</span>
                    <span><?= date('d.m.Y', strtotime($doc['created_at'])) ?></span>
                </div>
                <div class="doc-info-item">
                    <span class="doc-info-label">Status</span>
                    <span><?= statusBadge($doc['status']) ?></span>
                </div>
                <?php if ($doc['signed_at']): ?>
                <div class="doc-info-item">
                    <span class="doc-info-label">Imzolangan</span>
                    <span><?= date('d.m.Y H:i', strtotime($doc['signed_at'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="sidebar-card">
            <h3>Tekshirish QR</h3>
            <p class="text-sm text-muted">Bu hujjatning autentiklik QR kodi</p>
            <div id="verifyQr" style="text-align:center;margin-top:12px"></div>
            <p class="text-sm text-muted" style="margin-top:8px;word-break:break-all">
                <?= APP_URL ?>/documents/view.php?token=<?= e($doc['token']) ?>
            </p>
        </div>
    </div>
</div>

<script src="<?= qrcodeJsUrl() ?>" onerror="window.__qrFailed=true"></script>
<script>
(function() {
    var url = '<?= APP_URL ?>/documents/view.php?token=<?= $doc['token'] ?>';
    var el  = document.getElementById('verifyQr');
    if (!el) return;
    var fallback = '<a href="' + url + '" style="font-size:11px;word-break:break-all;color:#2563eb;display:block;margin:4px 0">Havolani ochish ↗</a>';
    if (window.__qrFailed || typeof QRCode === 'undefined') {
        el.innerHTML = fallback;
        return;
    }
    el.innerHTML = '';
    new QRCode(el, { text: url, width: 150, height: 150, correctLevel: QRCode.CorrectLevel.M });
})();
</script>
</body>
</html>
