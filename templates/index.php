<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db = getDB();

$successMsg = flash('success');

$templates = $db->query(
    "SELECT t.*, u.name as author FROM templates t
     LEFT JOIN users u ON t.created_by = u.id
     ORDER BY t.created_at DESC"
)->fetchAll();

renderHeader('Shablonlar');
?>
<div class="page-header">
    <div>
        <h1>Shablonlar</h1>
        <p class="text-muted">Hujjat shablonlarini boshqarish</p>
    </div>
    <a href="<?= APP_URL ?>/templates/create.php" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Yangi shablon
    </a>
</div>

<?php if ($successMsg): ?>
<div class="alert alert-success"><?= e($successMsg) ?></div>
<?php endif; ?>

<?php if (empty($templates)): ?>
<div class="empty-state">
    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
    <p>Hali shablon yo'q</p>
    <p class="text-muted">Birinchi shablonni yarating va undan hujjatlar hosil qiling</p>
    <a href="<?= APP_URL ?>/templates/create.php" class="btn btn-primary">Shablon yaratish</a>
</div>
<?php else: ?>
<div class="template-grid">
    <?php foreach ($templates as $tmpl): ?>
    <?php $hasFile = !empty($tmpl['file_path']); ?>
    <div class="template-card<?= $hasFile ? ' template-card-file' : '' ?>">
        <div class="template-card-header">
            <?php if ($hasFile): ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                <polyline points="10 9 9 9 8 9"/>
            </svg>
            <?php else: ?>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
            <?php endif; ?>
            <div class="template-actions">
                <a href="<?= APP_URL ?>/templates/edit.php?id=<?= $tmpl['id'] ?>"
                   class="icon-btn" title="Tahrirlash">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </a>
                <a href="<?= APP_URL ?>/documents/create.php?template=<?= $tmpl['id'] ?>"
                   class="icon-btn icon-btn-primary" title="Hujjat yaratish">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </a>
                <form method="POST" action="<?= APP_URL ?>/templates/edit.php?id=<?= $tmpl['id'] ?>"
                      style="display:inline"
                      onsubmit="return confirm('Shablonni o\'chirishni tasdiqlaysizmi?')">
                    <input type="hidden" name="_action" value="delete">
                    <button type="submit" class="icon-btn icon-btn-danger" title="O'chirish">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                            <path d="M10 11v6"/><path d="M14 11v6"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        <h3><?= e($tmpl['name']) ?></h3>
        <?php if ($tmpl['description']): ?>
        <p class="template-desc"><?= e($tmpl['description']) ?></p>
        <?php endif; ?>

        <?php if ($hasFile): ?>
        <div class="tmpl-file-row">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
            <span class="tmpl-file-name"><?= e($tmpl['file_orig_name'] ?? $tmpl['file_path']) ?></span>
        </div>
        <?php
        $absPath = realpath(__DIR__ . '/../uploads/templates/' . $tmpl['file_path']);
        $fExt    = strtolower(pathinfo($tmpl['file_orig_name'] ?? $tmpl['file_path'] ?? '', PATHINFO_EXTENSION));
        $protoMap = ['docx'=>'ms-word','doc'=>'ms-word','odt'=>'ms-word',
                     'xlsx'=>'ms-excel','xls'=>'ms-excel',
                     'pptx'=>'ms-powerpoint','ppt'=>'ms-powerpoint'];
        $fProto   = $protoMap[$fExt] ?? 'ms-word';
        $wordUrl  = $absPath
            ? $fProto . ':ofe|u|file:///' . str_replace('\\', '/', $absPath)
            : '#';
        ?>
        <div class="tmpl-open-row">
            <a href="<?= e($wordUrl) ?>" class="btn btn-primary btn-sm tmpl-word-btn">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                </svg>
                Word da ochish
            </a>
            <a href="<?= APP_URL ?>/templates/file_editor.php?id=<?= $tmpl['id'] ?>"
               class="btn btn-outline btn-sm">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
                Brauzerda
            </a>
            <a href="<?= APP_URL ?>/api/serve_file.php?id=<?= $tmpl['id'] ?>&dl=1"
               class="btn btn-outline btn-sm">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Yuklab
            </a>
        </div>
        <?php else: ?>
        <div class="template-meta">
            <span><?= e($tmpl['author'] ?? 'Noma\'lum') ?></span>
            <span><?= timeAgo($tmpl['created_at']) ?></span>
        </div>
        <?php $markers = extractMarkers($tmpl['content']); if (!empty($markers)): ?>
        <div class="marker-tags">
            <?php foreach (array_slice($markers, 0, 4) as $m): ?>
            <span class="marker-tag">{{<?= e($m) ?>}}</span>
            <?php endforeach; ?>
            <?php if (count($markers) > 4): ?>
            <span class="marker-tag-more">+<?= count($markers) - 4 ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<style>
.template-card-file { border-color: #bfdbfe; background: #f0f6ff; }
.tmpl-file-row {
    display: flex; align-items: center; gap: 6px;
    font-size: 12px; color: #2563eb; margin: 8px 0 4px;
    background: #dbeafe; border-radius: 6px; padding: 6px 8px;
}
.tmpl-file-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px; }
.tmpl-open-row { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }
.tmpl-word-btn { background: #2563eb; }
</style>



<?php renderFooter(); ?>
