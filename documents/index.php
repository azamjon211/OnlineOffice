<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db   = getDB();
$user = currentUser();

$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where  = ["d.created_by = ?"];
$params = [$user['id']];

if ($status && in_array($status, ['draft','pending','signed','rejected'])) {
    $where[]  = "d.status = ?";
    $params[] = $status;
}
if ($search) {
    $where[]  = "(d.title LIKE ? OR d.document_number LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql  = "SELECT d.*, u.name as author FROM documents d
         LEFT JOIN users u ON d.created_by = u.id
         WHERE " . implode(' AND ', $where) . "
         ORDER BY d.updated_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$docs = $stmt->fetchAll();

$successMsg = flash('success');
renderHeader('Hujjatlar');
?>
<div class="page-header">
    <div>
        <h1>Hujjatlar</h1>
    </div>
    <a href="<?= APP_URL ?>/documents/create.php" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Yangi hujjat
    </a>
</div>

<?php if ($successMsg): ?>
<div class="alert alert-success"><?= e($successMsg) ?></div>
<?php endif; ?>

<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="text" name="q" value="<?= e($search) ?>"
               placeholder="Sarlavha yoki raqam bo'yicha qidirish...">
        <button type="submit" class="btn btn-outline btn-sm">Qidirish</button>
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    </form>
    <div class="status-filters">
        <a href="?" class="filter-chip <?= !$status ? 'active' : '' ?>">Barchasi</a>
        <a href="?status=draft"   class="filter-chip <?= $status==='draft'    ? 'active' : '' ?>">Qoralama</a>
        <a href="?status=pending" class="filter-chip <?= $status==='pending'  ? 'active' : '' ?>">Kutilmoqda</a>
        <a href="?status=signed"  class="filter-chip <?= $status==='signed'   ? 'active' : '' ?>">Imzolangan</a>
    </div>
</div>

<?php if (empty($docs)): ?>
<div class="empty-state">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <p><?= $search ? 'Qidiruv natijasi topilmadi' : 'Hali hujjat yo\'q' ?></p>
    <?php if (!$search && !$status): ?>
    <a href="<?= APP_URL ?>/documents/create.php" class="btn btn-primary">Hujjat yaratish</a>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>Sarlavha</th>
                <th>Raqam</th>
                <th>Status</th>
                <th>Yaratilgan</th>
                <th>Yangilangan</th>
                <th>Amallar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($docs as $doc): ?>
            <tr>
                <td>
                    <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $doc['id'] ?>" class="doc-title-link">
                        <?= e($doc['title']) ?>
                    </a>
                </td>
                <td class="text-muted"><?= e($doc['document_number'] ? '№ '.$doc['document_number'] : '—') ?></td>
                <td><?= statusBadge($doc['status']) ?></td>
                <td class="text-muted text-sm"><?= date('d.m.Y', strtotime($doc['created_at'])) ?></td>
                <td class="text-muted text-sm"><?= timeAgo($doc['updated_at']) ?></td>
                <td>
                    <div class="row-actions">
                        <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $doc['id'] ?>"
                           class="icon-btn" title="Tahrirlash">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <a href="<?= APP_URL ?>/documents/view.php?token=<?= $doc['token'] ?>"
                           class="icon-btn" title="Ko'rish" target="_blank">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <?php if ($doc['status'] === 'draft'): ?>
                        <a href="<?= APP_URL ?>/documents/sign.php?id=<?= $doc['id'] ?>"
                           class="icon-btn icon-btn-primary" title="Imzolash">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
