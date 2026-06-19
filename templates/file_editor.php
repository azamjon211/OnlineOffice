<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/docx_helper.php';

requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect(APP_URL . '/templates/');

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$id]);
$tmpl = $stmt->fetch();
if (!$tmpl || empty($tmpl['file_path'])) redirect(APP_URL . '/templates/');

$filePath = __DIR__ . '/../uploads/templates/' . $tmpl['file_path'];
if (!file_exists($filePath)) {
    flash('success', 'Fayl diskda topilmadi');
    redirect(APP_URL . '/templates/edit.php?id=' . $id);
}

$origName = $tmpl['file_orig_name'] ?? $tmpl['file_path'];
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

// Only docx/odt are ZIP-based; .doc is binary OLE — cannot parse
if (!in_array($ext, ['docx', 'odt'])) {
    flash('success', '.doc formatdagi faylni brauzerda tahrirlash mumkin emas — faylni .docx ga o\'zgartiring');
    redirect(APP_URL . '/templates/edit.php?id=' . $id);
}

// ─── Handle POST ──────────────────────────────────────────────────────────────

$saveError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $bodyXml = html_to_body_xml($_POST['content']);
    $result  = docx_save($filePath, $bodyXml);
    if ($result['ok']) {
        flash('success', 'Shablon muvaffaqiyatli saqlandi');
        redirect(APP_URL . '/templates/file_editor.php?id=' . $id);
    } else {
        $saveError = $result['msg'];
    }
}

// ─── Load content ─────────────────────────────────────────────────────────────

$successMsg = flash('success');
$read       = docx_to_html($filePath);
$initHtml   = $read['html'];
$loadError  = $read['error'];

renderHeader(e($origName) . ' — Tahrirlash', true);
?>

<div class="page-header" style="margin-bottom:12px">
    <div>
        <a href="<?= APP_URL ?>/templates/edit.php?id=<?= $id ?>" class="text-muted" style="font-size:13px">
            ← Shablonga qaytish
        </a>
        <h1 style="margin-top:4px"><?= e($origName) ?></h1>
    </div>
    <div style="display:flex;gap:8px;align-items:center">
        <span id="saveStatus" class="save-status"></span>
        <a href="<?= APP_URL ?>/api/serve_file.php?id=<?= $id ?>&dl=1" class="btn btn-outline">
            Yuklab olish
        </a>
        <button id="saveBtn" class="btn btn-primary" onclick="saveContent()">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <polyline points="17 21 17 13 7 13"/><polyline points="7 3 7 8 15 8"/>
            </svg>
            Saqlash
        </button>
    </div>
</div>

<?php if ($successMsg): ?>
<div class="alert alert-success"><?= e($successMsg) ?></div>
<?php endif; ?>

<?php if ($loadError): ?>
<div class="alert alert-error">
    <strong>Yuklash xatosi:</strong> <?= e($loadError) ?>
</div>
<?php endif; ?>

<?php if ($saveError): ?>
<div class="alert alert-error">
    <strong>Saqlash xatosi:</strong> <?= e($saveError) ?>
</div>
<?php endif; ?>

<form id="editorForm" method="POST">
    <input type="hidden" name="content" id="contentInput">
</form>

<div id="quill-editor" style="min-height:600px;font-size:14px;line-height:1.8;
     background:#fff;border-radius:0 0 8px 8px"></div>

<style>
.ql-toolbar.ql-snow { border-radius:8px 8px 0 0; background:#f9fafb; }
.ql-container.ql-snow { border-radius:0 0 8px 8px; }
.doc-table  { border-collapse:collapse; width:100%; margin:8px 0; }
.doc-table td { border:1px solid #d1d5db; padding:6px 10px; }
.alert-error { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5;
    border-radius:8px; padding:12px 16px; margin-bottom:16px; font-size:14px; }
.save-status         { font-size:13px; color:#6b7280; }
.save-status.saved   { color:#16a34a; }
.save-status.unsaved { color:#d97706; }
.save-status.saving  { color:#2563eb; }
</style>

<script>
var quill = new Quill('#quill-editor', {
    theme: 'snow',
    modules: {
        toolbar: [
            [{ header: [1, 2, 3, 4, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ color: [] }, { background: [] }],
            [{ font: [] }, { size: ['small', false, 'large', 'huge'] }],
            [{ align: [] }],
            [{ list: 'ordered' }, { list: 'bullet' }],
            [{ indent: '-1' }, { indent: '+1' }],
            ['blockquote', 'link'],
            ['clean']
        ]
    }
});

quill.root.innerHTML = <?= json_encode($initHtml) ?>;

quill.on('text-change', function() {
    setStatus('unsaved', 'Saqlanmagan...');
});

function setStatus(cls, txt) {
    var el = document.getElementById('saveStatus');
    el.className = 'save-status ' + cls;
    el.textContent = txt;
}

function saveContent() {
    document.getElementById('contentInput').value = quill.root.innerHTML;
    setStatus('saving', 'Saqlanmoqda...');
    document.getElementById('editorForm').submit();
}

document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); saveContent(); }
});
</script>

<?php renderFooter(); ?>
