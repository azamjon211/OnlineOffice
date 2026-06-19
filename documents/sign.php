<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db   = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) {
    redirect(APP_URL . '/documents');
}

$signers = $db->prepare(
    "SELECT ds.*, u.name, u.email, u.position FROM document_signers ds
     JOIN users u ON ds.user_id = u.id
     WHERE ds.document_id = ? ORDER BY ds.sign_order"
);
$signers->execute([$id]);
$signers = $signers->fetchAll();

$viewUrl = APP_URL . '/documents/view.php?token=' . $doc['token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_to_sign') {
    // set document status to pending
    $db->prepare("UPDATE documents SET status = 'pending' WHERE id = ?")->execute([$id]);
    // generate sign tokens for each signer
    foreach ($signers as $signer) {
        if (!$signer['sign_token']) {
            $token = generateToken(24);
            $db->prepare("UPDATE document_signers SET sign_token = ? WHERE id = ?")
               ->execute([$token, $signer['id']]);
        }
    }
    flash('success', 'Hujjat imzolash uchun yuborildi!');
    redirect(APP_URL . '/documents/sign.php?id=' . $id);
}

// reload doc after possible update
$docStmt = $db->prepare("SELECT * FROM documents WHERE id = ?");
$docStmt->execute([$id]);
$doc = $docStmt->fetch();

$signersStmt = $db->prepare(
    "SELECT ds.*, u.name, u.email, u.position FROM document_signers ds
     JOIN users u ON ds.user_id = u.id WHERE ds.document_id = ? ORDER BY ds.sign_order"
);
$signersStmt->execute([$id]);
$signers = $signersStmt->fetchAll();

$success = flash('success');
renderHeader('Imzolash — ' . $doc['title']);
?>
<div class="page-header">
    <div>
        <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $id ?>" class="back-link">← Tahrirlashga qaytish</a>
        <h1>Hujjatni imzolash</h1>
        <p class="text-muted"><?= e($doc['title']) ?></p>
    </div>
</div>

<?php if ($success): ?>
<div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<div class="sign-layout">
    <div class="sign-main">
        <div class="sign-section">
            <h2>Hujjat ko'rinishi</h2>
            <div class="doc-preview-box">
                <div class="doc-preview-header">
                    <strong><?= e($doc['title']) ?></strong>
                    <?php if ($doc['document_number']): ?>
                    <span class="text-muted">№ <?= e($doc['document_number']) ?></span>
                    <?php endif; ?>
                    <?= statusBadge($doc['status']) ?>
                </div>
                <div class="doc-preview-content ql-editor">
                    <?= $doc['content'] ?>
                </div>
            </div>
        </div>
    </div>

    <div class="sign-sidebar">
        <div class="sidebar-card">
            <h3>Imzochilar ro'yxati</h3>
            <?php if (empty($signers)): ?>
            <div class="empty-state-sm">
                <p>Imzochi qo'shilmagan</p>
                <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $id ?>" class="btn btn-outline btn-sm">
                    Tahrirlashda qo'shish
                </a>
            </div>
            <?php else: ?>
            <div class="signers-list">
                <?php foreach ($signers as $signer): ?>
                <div class="signer-item signer-item-full">
                    <div class="signer-avatar"><?= mb_substr($signer['name'], 0, 1) ?></div>
                    <div class="signer-info" style="flex:1">
                        <span class="signer-name"><?= e($signer['name']) ?></span>
                        <span class="signer-pos"><?= e($signer['position'] ?? '') ?></span>
                        <span class="text-sm text-muted"><?= e($signer['email']) ?></span>
                    </div>
                    <div>
                        <?php if ($signer['status'] === 'signed'): ?>
                        <span class="badge badge-signed">Imzolandi</span>
                        <?php elseif ($signer['status'] === 'rejected'): ?>
                        <span class="badge badge-rejected">Rad etildi</span>
                        <?php else: ?>
                        <span class="badge badge-pending">Kutilmoqda</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($signer['sign_token']): ?>
                <div class="signer-qr-row">
                    <div id="qr-<?= $signer['id'] ?>" class="qr-placeholder"></div>
                    <div class="signer-qr-info">
                        <span class="text-sm">QR skanerlang yoki:</span>
                        <a href="<?= APP_URL ?>/documents/confirm_sign.php?token=<?= $signer['sign_token'] ?>"
                           class="text-sm link-more" target="_blank">Havolani ochish</a>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($doc['status'] === 'draft' && !empty($signers)): ?>
        <form method="POST">
            <input type="hidden" name="action" value="send_to_sign">
            <button type="submit" class="btn btn-primary btn-block">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Imzolashga yuborish
            </button>
        </form>
        <?php endif; ?>

        <div class="sidebar-card">
            <h3>Ko'rish QR kodi</h3>
            <p class="text-sm text-muted">Bu QR kod hujjatni ko'rish uchun (imzosiz)</p>
            <div id="viewQr" style="text-align:center;margin-top:12px"></div>
        </div>
    </div>
</div>

<script src="<?= qrcodeJsUrl() ?>" onerror="window.__qrFailed=true"></script>
<script>
(function() {
    function drawQR(containerId, url, size) {
        var el = document.getElementById(containerId);
        if (!el) return;
        if (window.__qrFailed || typeof QRCode === 'undefined') {
            el.innerHTML = '<a href="' + url + '" target="_blank" style="font-size:11px;word-break:break-all;color:#2563eb">Havolani ochish ↗</a>';
            return;
        }
        el.innerHTML = '';
        new QRCode(el, { text: url, width: size || 140, height: size || 140, correctLevel: QRCode.CorrectLevel.M });
    }

    <?php
    $signerQrData = [];
    foreach ($signers as $s) {
        if (!empty($s['sign_token'])) {
            $signerQrData[] = ['id' => $s['id'], 'url' => APP_URL . '/documents/confirm_sign.php?token=' . $s['sign_token']];
        }
    }
    ?>
    var signerQrs = <?= json_encode($signerQrData) ?>;
    signerQrs.forEach(function(item) {
        drawQR('qr-' + item.id, item.url, 120);
    });

    drawQR('viewQr', '<?= $viewUrl ?>', 140);
})();
</script>

<?php renderFooter(); ?>
