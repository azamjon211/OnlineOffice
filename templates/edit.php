<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$id]);
$tmpl = $stmt->fetch();
if (!$tmpl) {
    flash('error', 'Shablon topilmadi.');
    redirect(APP_URL . '/templates');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['_action'] ?? '') === 'delete') {
        // Fayl ham bo'lsa o'chiramiz
        if (!empty($tmpl['file_path'])) {
            $fp = __DIR__ . '/../uploads/templates/' . $tmpl['file_path'];
            if (file_exists($fp)) unlink($fp);
        }
        $db->prepare("DELETE FROM templates WHERE id = ?")->execute([$id]);
        flash('success', 'Shablon o\'chirildi.');
        redirect(APP_URL . '/templates');
    }

    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $content     = $_POST['content'] ?? '';
    $removeFile  = ($_POST['remove_file'] ?? '') === '1';

    if (!$name) {
        $error = 'Shablon nomi majburiy.';
    } else {
        $filePath     = $tmpl['file_path'];
        $fileOrigName = $tmpl['file_orig_name'] ?? null;

        // Yangi fayl yuklash
        if (!empty($_FILES['tmpl_file']['name']) && $_FILES['tmpl_file']['error'] === UPLOAD_ERR_OK) {
            $allowed  = ['doc','docx','odt','xls','xlsx','ppt','pptx','pdf'];
            $origName = basename($_FILES['tmpl_file']['name']);
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Faqat Word, Excel, PowerPoint yoki PDF fayllar ruxsat etiladi.';
            } else {
                // Eskisini o'chiramiz
                if ($filePath) {
                    $old = __DIR__ . '/../uploads/templates/' . $filePath;
                    if (file_exists($old)) unlink($old);
                }
                $uploadDir = __DIR__ . '/../uploads/templates/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                move_uploaded_file($_FILES['tmpl_file']['tmp_name'], $uploadDir . $safeName);
                $filePath     = $safeName;
                $fileOrigName = $origName;
            }
        } elseif ($removeFile && $filePath) {
            $old = __DIR__ . '/../uploads/templates/' . $filePath;
            if (file_exists($old)) unlink($old);
            $filePath     = null;
            $fileOrigName = null;
        }

        if (!$error) {
            $db->prepare(
                "UPDATE templates SET name=?, description=?, content=?, file_path=?, file_orig_name=? WHERE id=?"
            )->execute([$name, $description, $content, $filePath, $fileOrigName, $id]);
            flash('success', 'Shablon yangilandi!');
            redirect(APP_URL . '/templates');
        }
    }
}

$hasFile = !empty($tmpl['file_path']);
renderHeader('Shablonni tahrirlash', true);
?>
<div class="page-header">
    <div>
        <a href="<?= APP_URL ?>/templates" class="back-link">← Shablonlarga qaytish</a>
        <h1>Shablonni tahrirlash</h1>
    </div>
    <div class="btn-group">
        <a href="<?= APP_URL ?>/documents/create.php?template=<?= $id ?>" class="btn btn-outline">
            + Hujjat yaratish
        </a>
        <button onclick="saveTemplate()" class="btn btn-primary">Saqlash</button>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<form id="templateForm" method="POST" enctype="multipart/form-data">
<input type="hidden" name="remove_file" id="removeFileInput" value="0">

<div class="form-row mb-4" style="margin-top:4px">
    <div class="form-group" style="flex:2">
        <label>Shablon nomi</label>
        <input type="text" name="name" id="tmplName" value="<?= e($tmpl['name']) ?>" required>
    </div>
    <div class="form-group" style="flex:3">
        <label>Tavsif</label>
        <input type="text" name="description" value="<?= e($tmpl['description'] ?? '') ?>">
    </div>
</div>

<?php if ($hasFile): ?>
<!-- Fayl ko'rinishi -->
<div class="tmpl-edit-file-section">
    <div class="tmpl-edit-file-card" id="currentFileCard">
        <?php
        $origName = $tmpl['file_orig_name'] ?? $tmpl['file_path'];
        $ext      = strtoupper(pathinfo($origName, PATHINFO_EXTENSION));
        $fileUrl  = '/uploads/templates/' . $tmpl['file_path'];
        $absPath  = realpath(__DIR__ . '/../uploads/templates/' . $tmpl['file_path']);
        $fExtLow  = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $protoMap = ['docx'=>'ms-word','doc'=>'ms-word','odt'=>'ms-word',
                     'xlsx'=>'ms-excel','xls'=>'ms-excel',
                     'pptx'=>'ms-powerpoint','ppt'=>'ms-powerpoint'];
        $wordUrl  = $absPath
            ? ($protoMap[$fExtLow] ?? 'ms-word') . ':ofe|u|file:///' . str_replace('\\', '/', $absPath)
            : '#';
        ?>
        <div class="tmpl-efcard-left">
            <svg width="40" height="50" viewBox="0 0 40 50">
                <rect width="40" height="50" rx="4" fill="#dbeafe"/>
                <rect y="32" width="40" height="18" rx="0" fill="#2563eb"/>
                <text x="4" y="47" font-family="Arial" font-size="10" fill="#fff" font-weight="bold"><?= e($ext) ?></text>
                <path d="M26 2 L40 16 L26 16 Z" fill="#bfdbfe"/>
                <polyline points="26,2 26,16 40,16" fill="none" stroke="#93c5fd" stroke-width="1"/>
            </svg>
        </div>
        <div class="tmpl-efcard-info">
            <div class="tmpl-efcard-name"><?= e($origName) ?></div>
            <div class="tmpl-efcard-actions">
                <a href="<?= e($wordUrl) ?>" class="btn btn-primary btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                    Word da ochish
                </a>
                <a href="<?= APP_URL ?>/templates/file_editor.php?id=<?= $id ?>"
                   class="btn btn-outline btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Brauzerda
                </a>
                <a href="<?= APP_URL ?>/api/serve_file.php?id=<?= $id ?>&dl=1"
                   class="btn btn-outline btn-sm" download>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Yuklab olish
                </a>
                <button type="button" class="btn btn-outline btn-sm" onclick="showReplaceFile()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="1 4 1 10 7 10"/>
                        <path d="M3.51 15a9 9 0 1 0 .49-3.79"/>
                    </svg>
                    Almashtirish
                </button>
                <button type="button" class="btn btn-outline btn-sm" style="color:#dc2626;border-color:#fca5a5"
                        onclick="confirmRemoveFile()">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    </svg>
                    O'chirish
                </button>
            </div>
        </div>
    </div>

    <!-- Yangi fayl yuklash (almashtirish) -->
    <div id="replaceFileZone" style="display:none; margin-top:12px">
        <div class="tmpl-file-drop" id="replDrop"
             onclick="document.getElementById('tmplFileInput').click()"
             ondragover="event.preventDefault();this.classList.add('dragover')"
             ondragleave="this.classList.remove('dragover')"
             ondrop="handleReplDrop(event)">
            <input type="file" name="tmpl_file" id="tmplFileInput" style="display:none"
                   accept=".doc,.docx,.odt,.xls,.xlsx,.ppt,.pptx,.pdf"
                   onchange="onReplFileSelect(this)">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.5">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="12" y1="18" x2="12" y2="12"/>
                <line x1="9" y1="15" x2="15" y2="15"/>
            </svg>
            <p style="color:#2563eb;font-weight:600;margin:8px 0 4px">Yangi fayl tanlang</p>
            <p style="font-size:12px;color:#6b7280">.doc .docx .xls .xlsx .ppt .pptx .pdf</p>
        </div>
        <div id="replFilePreview" style="display:none" class="tmpl-file-preview-card" style="margin-top:8px">
            <span class="tmpl-fp-name" id="replFpName">—</span>
            <span class="tmpl-fp-size" id="replFpSize">—</span>
            <button type="button" class="btn btn-outline btn-sm" onclick="clearReplFile()">Bekor qilish</button>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Fayl yo'q — matn muharriri yoki fayl yuklash -->
<div class="tmpl-mode-tabs" style="margin-bottom:12px">
    <button type="button" class="tmpl-mode-tab active" id="tabEditor" onclick="switchMode('editor')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
        </svg>
        Matn muharriri
    </button>
    <button type="button" class="tmpl-mode-tab" id="tabFile" onclick="switchMode('file')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
        </svg>
        Word/Office fayl yuklash
    </button>
</div>
<input type="hidden" name="mode" id="modeInput" value="editor">
<?php endif; ?>

<!-- Quill editor (faqat fayl bo'lmagan shablonlar uchun) -->
<?php if (!$hasFile): ?>
<div id="panelEditor">
    <div class="editor-layout">
        <div class="editor-main">
            <div class="editor-toolbar-hint">
                <div class="hint-box">
                    <strong>Marker qo'shish:</strong>
                    <div class="marker-examples">
                        <span class="marker-chip" onclick="insertMarker('document_number')">{{document_number}}</span>
                        <span class="marker-chip" onclick="insertMarker('date')">{{date}}</span>
                        <span class="marker-chip" onclick="insertMarker('full_name')">{{full_name}}</span>
                        <span class="marker-chip" onclick="insertMarker('position')">{{position}}</span>
                        <span class="marker-chip" onclick="insertMarker('organization')">{{organization}}</span>
                        <span class="marker-chip" onclick="insertMarker('full_name_2')">{{full_name_2}}</span>
                        <span class="marker-chip" onclick="insertMarker('position_2')">{{position_2}}</span>
                    </div>
                </div>
            </div>
            <div id="quill-editor" style="min-height:500px"></div>
            <input type="hidden" name="content" id="contentInput">
        </div>
        <div class="editor-sidebar">
            <div class="sidebar-card">
                <h3>Markerlar</h3>
                <div id="markerList" class="marker-list-preview"></div>
            </div>
            <div class="sidebar-card sidebar-card-danger">
                <h3>Xavfli zona</h3>
                <p class="text-sm text-muted">Shablonni o'chirib bo'lmaydi, agar undan hujjatlar yaratilgan bo'lsa</p>
                <form method="POST" onsubmit="return confirm('Shablonni o\'chirishni tasdiqlaysizmi?')">
                    <input type="hidden" name="_action" value="delete">
                    <button type="submit" class="btn btn-danger btn-sm btn-block">O'chirish</button>
                </form>
            </div>
        </div>
    </div>
</div>
<div id="panelFile" style="display:none">
    <div class="tmpl-file-upload-area">
        <div class="tmpl-file-drop" id="fileDrop"
             onclick="document.getElementById('newFileInput').click()"
             ondragover="event.preventDefault();this.classList.add('dragover')"
             ondragleave="this.classList.remove('dragover')"
             ondrop="handleFileDrop(event)">
            <input type="file" name="tmpl_file" id="newFileInput" style="display:none"
                   accept=".doc,.docx,.odt,.xls,.xlsx,.ppt,.pptx,.pdf"
                   onchange="onTmplFileSelect(this)">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="12" y1="18" x2="12" y2="12"/>
                <line x1="9" y1="15" x2="15" y2="15"/>
            </svg>
            <p class="tmpl-drop-title">Word, Excel, PowerPoint yoki PDF fayl tanlang</p>
            <p class="tmpl-drop-sub">.doc .docx .xls .xlsx .ppt .pptx .pdf</p>
        </div>
        <div id="tmplFilePreview" style="display:none" class="tmpl-file-preview-card">
            <div class="tmpl-fp-icon">
                <svg width="40" height="50" viewBox="0 0 40 50">
                    <rect width="40" height="50" rx="4" fill="#dbeafe"/>
                    <rect y="32" width="40" height="18" rx="0" fill="#2563eb"/>
                    <text x="4" y="47" font-family="Arial" font-size="10" fill="#fff" font-weight="bold" id="tmplExtLabel">DOCX</text>
                </svg>
            </div>
            <div class="tmpl-fp-info">
                <div class="tmpl-fp-name" id="tmplFpName">—</div>
                <div class="tmpl-fp-size" id="tmplFpSize">—</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="clearTmplFile()">O'chirish</button>
        </div>
    </div>
</div>
<?php else: ?>
<!-- Fayl bor — faqat delete tugmasi sidebar da -->
<div style="margin-top:24px">
    <div class="sidebar-card sidebar-card-danger" style="max-width:320px">
        <h3>Xavfli zona</h3>
        <p class="text-sm text-muted">Shablonni o'chirib bo'lmaydi, agar undan hujjatlar yaratilgan bo'lsa</p>
        <form method="POST" onsubmit="return confirm('Shablonni o\'chirishni tasdiqlaysizmi?')">
            <input type="hidden" name="_action" value="delete">
            <button type="submit" class="btn btn-danger btn-sm btn-block">O'chirish</button>
        </form>
    </div>
</div>
<?php endif; ?>

</form>

<style>
.tmpl-mode-tabs { display:flex; gap:8px; }
.tmpl-mode-tab {
    display:flex; align-items:center; gap:7px; padding:9px 18px;
    border:2px solid #e5e7eb; border-radius:8px; background:#fff;
    font-size:14px; font-weight:500; cursor:pointer; color:#374151; transition:all .15s;
}
.tmpl-mode-tab.active { border-color:#2563eb; background:#eff6ff; color:#2563eb; }
.tmpl-edit-file-section { margin-bottom:24px; }
.tmpl-edit-file-card {
    display:flex; align-items:center; gap:16px;
    border:2px solid #bfdbfe; border-radius:12px; padding:18px 20px;
    background:#f0f7ff;
}
.tmpl-efcard-info { flex:1; }
.tmpl-efcard-name { font-weight:700; font-size:15px; color:#1e3a5f; margin-bottom:10px; word-break:break-all; }
.tmpl-efcard-actions { display:flex; gap:8px; flex-wrap:wrap; }
.tmpl-file-upload-area { max-width:700px; }
.tmpl-file-drop {
    border:2px dashed #93c5fd; border-radius:12px; padding:40px 32px;
    text-align:center; cursor:pointer; background:#f0f7ff; transition:all .15s;
}
.tmpl-file-drop:hover, .tmpl-file-drop.dragover { border-color:#2563eb; background:#dbeafe; }
.tmpl-drop-title { font-size:16px; font-weight:600; color:#1d4ed8; margin:16px 0 6px; }
.tmpl-drop-sub { font-size:12px; color:#6b7280; }
.tmpl-file-preview-card {
    display:flex; align-items:center; gap:16px; margin-top:16px;
    border:1px solid #bfdbfe; border-radius:10px; padding:14px 18px; background:#f0f7ff;
}
.tmpl-fp-info { flex:1; }
.tmpl-fp-name { font-weight:600; font-size:14px; color:#1e3a5f; word-break:break-all; }
.tmpl-fp-size { font-size:12px; color:#6b7280; margin-top:4px; }
</style>

<script>
<?php if (!$hasFile): ?>
var quill;
document.addEventListener('DOMContentLoaded', function() {
    quill = new Quill('#quill-editor', {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ color: [] }, { background: [] }],
                [{ font: [] }],
                [{ size: ['small', false, 'large', 'huge'] }],
                [{ align: [] }],
                [{ list: 'ordered' }, { list: 'bullet' }],
                [{ indent: '-1' }, { indent: '+1' }],
                ['blockquote'],
                ['clean']
            ]
        }
    });
    quill.root.innerHTML = <?= json_encode($tmpl['content']) ?>;
    quill.on('text-change', updateSidebar);
    updateSidebar();
});

function updateSidebar() {
    var html = quill ? quill.root.innerHTML : '';
    document.getElementById('contentInput').value = html;
    var seen = {}, markers = [], re = /\{\{([a-zA-Z0-9_]+)\}\}/g, m;
    while ((m = re.exec(html)) !== null) {
        if (!seen[m[1]]) { seen[m[1]] = true; markers.push(m[1]); }
    }
    var labels = {
        document_number:'Hujjat raqami', date:'Sana', city:'Shahar',
        full_name:'Ism Familiya 1', position:'Lavozim 1', organization:'Tashkilot',
        full_name_2:'Ism Familiya 2', position_2:'Lavozim 2',
        full_name_3:'Ism Familiya 3', position_3:'Lavozim 3',
        subject:'Mavzu', content:'Mazmun'
    };
    var list = document.getElementById('markerList');
    list.innerHTML = markers.length === 0
        ? '<p class="text-muted text-sm">Marker topilmadi</p>'
        : markers.map(function(k) {
            var label = labels[k] || k.replace(/_/g, ' ');
            return '<div class="marker-preview-item">'
                 + '<span class="marker-key">{{' + k + '}}</span>'
                 + '<span class="marker-label">' + label + '</span>'
                 + '</div>';
          }).join('');
}

function insertMarker(name) {
    if (!quill) return;
    quill.focus();
    var range = quill.getSelection();
    var idx = (range && range.index >= 0) ? range.index : quill.getLength() - 1;
    if (idx < 0) idx = 0;
    quill.insertText(idx, '{{' + name + '}}');
    quill.setSelection(idx + name.length + 4);
    updateSidebar();
}

function switchMode(mode) {
    document.getElementById('modeInput').value = mode;
    document.getElementById('panelEditor').style.display = mode === 'editor' ? '' : 'none';
    document.getElementById('panelFile').style.display   = mode === 'file'   ? '' : 'none';
    document.getElementById('tabEditor').classList.toggle('active', mode === 'editor');
    document.getElementById('tabFile').classList.toggle('active', mode === 'file');
}

function onTmplFileSelect(input) {
    if (input.files.length) showTmplFile(input.files[0]);
}
function handleFileDrop(e) {
    e.preventDefault();
    document.getElementById('fileDrop').classList.remove('dragover');
    if (e.dataTransfer.files.length) showTmplFile(e.dataTransfer.files[0]);
}
function showTmplFile(file) {
    var ext = file.name.split('.').pop().toUpperCase();
    document.getElementById('tmplExtLabel').textContent = ext;
    document.getElementById('tmplFpName').textContent = file.name;
    document.getElementById('tmplFpSize').textContent = (file.size / 1024).toFixed(0) + ' KB';
    document.getElementById('fileDrop').style.display = 'none';
    document.getElementById('tmplFilePreview').style.display = 'flex';
}
function clearTmplFile() {
    document.getElementById('newFileInput').value = '';
    document.getElementById('fileDrop').style.display = '';
    document.getElementById('tmplFilePreview').style.display = 'none';
}
<?php endif; ?>

function saveTemplate() {
    if (!document.getElementById('tmplName').value.trim()) {
        alert('Shablon nomini kiriting!');
        document.getElementById('tmplName').focus();
        return;
    }
    <?php if (!$hasFile): ?>
    var mode = document.getElementById('modeInput') ? document.getElementById('modeInput').value : 'editor';
    if (mode === 'editor' && typeof quill !== 'undefined' && quill) {
        document.getElementById('contentInput').value = quill.root.innerHTML;
    }
    <?php endif; ?>
    document.getElementById('templateForm').submit();
}

function showReplaceFile() {
    document.getElementById('replaceFileZone').style.display = '';
}
function onReplFileSelect(input) {
    if (!input.files.length) return;
    var file = input.files[0];
    document.getElementById('replFpName').textContent = file.name;
    document.getElementById('replFpSize').textContent = (file.size/1024).toFixed(0) + ' KB';
    document.getElementById('replaceFileZone').querySelector('.tmpl-file-drop').style.display = 'none';
    document.getElementById('replFilePreview').style.display = 'flex';
}
function handleReplDrop(e) {
    e.preventDefault();
    document.getElementById('replDrop').classList.remove('dragover');
    if (e.dataTransfer.files.length) {
        document.getElementById('tmplFileInput').files = e.dataTransfer.files;
        onReplFileSelect(document.getElementById('tmplFileInput'));
    }
}
function clearReplFile() {
    document.getElementById('tmplFileInput').value = '';
    document.getElementById('replaceFileZone').querySelector('.tmpl-file-drop').style.display = '';
    document.getElementById('replFilePreview').style.display = 'none';
}
function confirmRemoveFile() {
    if (!confirm('Faylni shablondan o\'chirishni tasdiqlaysizmi?')) return;
    document.getElementById('removeFileInput').value = '1';
    document.getElementById('templateForm').submit();
}


</script>

<?php renderFooter(!$hasFile); ?>
