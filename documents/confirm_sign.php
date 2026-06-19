<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/database.php';

startSession();
$token = trim($_GET['token'] ?? '');
if (!$token) {
    http_response_code(400);
    die('Noto\'g\'ri havola');
}

$db = getDB();
$stmt = $db->prepare(
    "SELECT ds.*, d.title, d.content, d.document_number, d.id as doc_id, d.token as doc_token,
            u.name as signer_name, u.position as signer_position
     FROM document_signers ds
     JOIN documents d ON ds.document_id = d.id
     JOIN users u ON ds.user_id = u.id
     WHERE ds.sign_token = ?"
);
$stmt->execute([$token]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    die('Imzo havolasi topilmadi yoki muddati o\'tgan');
}

$signed  = $row['status'] === 'signed';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$signed) {
    $action  = $_POST['action'] ?? 'sign';
    $comment = trim($_POST['comment'] ?? '');
    $status  = $action === 'reject' ? 'rejected' : 'signed';
    $now     = date('Y-m-d H:i:s');

    $db->prepare(
        "UPDATE document_signers SET status = ?, signed_at = ?, comment = ? WHERE sign_token = ?"
    )->execute([$status, $now, $comment, $token]);

    // check if all signers have signed
    $pending = $db->prepare(
        "SELECT COUNT(*) FROM document_signers WHERE document_id = ? AND status = 'pending'"
    );
    $pending->execute([$row['doc_id']]);
    if ($pending->fetchColumn() == 0) {
        $rejected = $db->prepare(
            "SELECT COUNT(*) FROM document_signers WHERE document_id = ? AND status = 'rejected'"
        );
        $rejected->execute([$row['doc_id']]);
        $newStatus = $rejected->fetchColumn() > 0 ? 'rejected' : 'signed';
        $signedAt  = $newStatus === 'signed' ? $now : null;
        $db->prepare("UPDATE documents SET status = ?, signed_at = ? WHERE id = ?")
           ->execute([$newStatus, $signedAt, $row['doc_id']]);
    }

    $message = $status === 'signed' ? 'signed' : 'rejected';
    // reload
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    $signed = true;
}
?>
<!DOCTYPE html>
<html lang="uz">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Imzo tasdiqlash — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
</head>
<body class="confirm-body">

<div class="confirm-layout">
    <div class="confirm-header">
        <div class="confirm-brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            <?= APP_NAME ?>
        </div>
        <div>
            <strong><?= e($row['title']) ?></strong>
            <?php if ($row['document_number']): ?>
            <span class="text-muted"> № <?= e($row['document_number']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="confirm-doc">
        <div class="ql-editor doc-preview-content">
            <?= $row['content'] ?>
        </div>
    </div>

    <div class="confirm-action-bar">
        <?php if ($message === 'signed'): ?>
        <div class="confirm-success">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <div>
                <strong>Muvaffaqiyatli imzolandi!</strong>
                <p><?= e($row['signer_name']) ?> tomonidan imzo qo'yildi.</p>
                <a href="<?= APP_URL ?>/documents/view.php?token=<?= $row['doc_token'] ?>"
                   class="btn btn-outline btn-sm" style="margin-top:10px;display:inline-flex">
                    Hujjatni ko'rish →
                </a>
            </div>
        </div>
        <?php elseif ($message === 'rejected'): ?>
        <div class="confirm-rejected">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            <div>
                <strong>Rad etildi</strong>
                <p>Hujjat imzolanmadi.</p>
                <a href="<?= APP_URL ?>/documents/view.php?token=<?= $row['doc_token'] ?>"
                   class="btn btn-outline btn-sm" style="margin-top:10px;display:inline-flex">
                    Hujjatni ko'rish →
                </a>
            </div>
        </div>
        <?php elseif ($row['status'] === 'signed'): ?>
        <div class="confirm-success">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <div>
                <strong>Allaqachon imzolangan</strong>
                <p><?= date('d.m.Y H:i', strtotime($row['signed_at'])) ?> da imzolandi.</p>
                <a href="<?= APP_URL ?>/documents/view.php?token=<?= $row['doc_token'] ?>"
                   class="btn btn-outline btn-sm" style="margin-top:10px;display:inline-flex">
                    Hujjatni ko'rish →
                </a>
            </div>
        </div>
        <?php elseif ($row['status'] === 'rejected'): ?>
        <div class="confirm-rejected">
            <strong>Bu hujjat rad etilgan</strong>
            <a href="<?= APP_URL ?>/documents/view.php?token=<?= $row['doc_token'] ?>"
               class="btn btn-outline btn-sm" style="margin-top:10px;display:inline-flex">
                Hujjatni ko'rish →
            </a>
        </div>
        <?php else: ?>
        <div class="confirm-signer-info">
            <div class="signer-avatar"><?= mb_substr($row['signer_name'], 0, 1) ?></div>
            <div>
                <strong><?= e($row['signer_name']) ?></strong>
                <span class="text-muted"><?= e($row['signer_position'] ?? '') ?></span>
            </div>
        </div>
        <form method="POST" class="confirm-form" id="signForm">
            <div class="form-group">
                <label>Izoh (ixtiyoriy)</label>
                <textarea name="comment" rows="2" placeholder="Imzo yoki rad etish sababini yozing..."></textarea>
            </div>
            <div class="confirm-btns">
                <button type="submit" name="action" value="reject"
                        class="btn btn-danger"
                        onclick="return confirm('Hujjatni rad etishni tasdiqlaysizmi?')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Rad etish
                </button>
                <button type="submit" name="action" value="sign" class="btn btn-success">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Imzolashni tasdiqlash
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
