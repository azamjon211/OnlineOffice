<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/layout.php';

requireLogin();
$db   = getDB();
$user = currentUser();

$totalDocs = $db->prepare("SELECT COUNT(*) FROM documents WHERE created_by = ?");
$totalDocs->execute([$user['id']]);
$totalDocs = $totalDocs->fetchColumn();

$pendingSign = $db->prepare(
    "SELECT COUNT(*) FROM document_signers ds
     JOIN documents d ON ds.document_id = d.id
     WHERE ds.user_id = ? AND ds.status = 'pending'"
);
$pendingSign->execute([$user['id']]);
$pendingSign = $pendingSign->fetchColumn();

$totalTemplates = $db->query("SELECT COUNT(*) FROM templates")->fetchColumn();

$recentDocs = $db->prepare(
    "SELECT d.*, u.name as author FROM documents d
     LEFT JOIN users u ON d.created_by = u.id
     WHERE d.created_by = ?
     ORDER BY d.updated_at DESC LIMIT 6"
);
$recentDocs->execute([$user['id']]);
$recentDocs = $recentDocs->fetchAll();

renderHeader('Bosh sahifa');
?>
<div class="page-header">
    <div>
        <h1>Xush kelibsiz, <?= e($user['name']) ?>!</h1>
        <p class="text-muted"><?= date('d.m.Y') ?> — <?= e($user['position'] ?? '') ?></p>
    </div>
    <a href="<?= APP_URL ?>/documents/create.php" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Yangi hujjat
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background:#dbeafe;color:#2563eb">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= $totalDocs ?></span>
            <span class="stat-label">Mening hujjatlarim</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fef9c3;color:#ca8a04">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= $pendingSign ?></span>
            <span class="stat-label">Imzo kutmoqda</span>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#dcfce7;color:#16a34a">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
        </div>
        <div class="stat-info">
            <span class="stat-number"><?= $totalTemplates ?></span>
            <span class="stat-label">Shablonlar</span>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-header">
        <h2>So'nggi hujjatlar</h2>
        <a href="<?= APP_URL ?>/documents" class="link-more">Barchasini ko'rish →</a>
    </div>
    <?php if (empty($recentDocs)): ?>
    <div class="empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        <p>Hali hujjat yo'q</p>
        <a href="<?= APP_URL ?>/documents/create.php" class="btn btn-primary btn-sm">Birinchi hujjatni yaratish</a>
    </div>
    <?php else: ?>
    <div class="doc-grid">
        <?php foreach ($recentDocs as $doc): ?>
        <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $doc['id'] ?>" class="doc-card">
            <div class="doc-card-icon">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </div>
            <div class="doc-card-body">
                <h3><?= e($doc['title']) ?></h3>
                <p><?= e($doc['document_number'] ? '№ ' . $doc['document_number'] : '') ?></p>
            </div>
            <div class="doc-card-footer">
                <?= statusBadge($doc['status']) ?>
                <span class="doc-time"><?= timeAgo($doc['updated_at']) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="quick-actions">
    <h2>Tezkor harakatlar</h2>
    <div class="action-grid">
        <a href="<?= APP_URL ?>/documents/create.php" class="action-card">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
            <span>Yangi hujjat</span>
        </a>
        <a href="<?= APP_URL ?>/templates/create.php" class="action-card">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
            <span>Yangi shablon</span>
        </a>
        <a href="<?= APP_URL ?>/documents?status=pending" class="action-card">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ca8a04" stroke-width="1.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>Imzo kutmoqda</span>
        </a>
    </div>
</div>

<?php renderFooter(); ?>
