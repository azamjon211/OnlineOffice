<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db   = getDB();
$user = currentUser();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $content     = $_POST['content'] ?? '';
    $mode        = $_POST['mode'] ?? 'editor'; // 'editor' yoki 'file'

    if (!$name) {
        $error = 'Shablon nomi majburiy.';
    } elseif ($mode === 'file') {
        // Fayl yuklash rejimi
        if (empty($_FILES['tmpl_file']['name']) || $_FILES['tmpl_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Shablon faylini tanlang.';
        } else {
            $allowed = ['doc','docx','odt','xls','xlsx','ppt','pptx','pdf'];
            $origName = basename($_FILES['tmpl_file']['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Faqat Word, Excel, PowerPoint yoki PDF fayllar ruxsat etiladi.';
            } else {
                $uploadDir = __DIR__ . '/../uploads/templates/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
                move_uploaded_file($_FILES['tmpl_file']['tmp_name'], $uploadDir . $safeName);

                $stmt = $db->prepare(
                    "INSERT INTO templates (name, description, content, file_path, file_orig_name, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$name, $description, '', $safeName, $origName, $user['id']]);
                flash('success', 'Shablon muvaffaqiyatli yaratildi!');
                redirect(APP_URL . '/templates');
            }
        }
    } else {
        // Quill editor rejimi
        if (!$content) {
            $error = 'Shablon mazmuni majburiy.';
        } else {
            $stmt = $db->prepare(
                "INSERT INTO templates (name, description, content, created_by) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $description, $content, $user['id']]);
            flash('success', 'Shablon muvaffaqiyatli yaratildi!');
            redirect(APP_URL . '/templates');
        }
    }
}

renderHeader('Shablon yaratish', true);
?>
<div class="page-header">
    <div>
        <a href="<?= APP_URL ?>/templates" class="back-link">← Shablonlarga qaytish</a>
        <h1>Yangi shablon</h1>
    </div>
    <button onclick="saveTemplate()" class="btn btn-primary">Saqlash</button>
</div>

<?php if ($error): ?>
<div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<!-- Rejim tanlash -->
<div class="tmpl-mode-tabs">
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

<form id="templateForm" method="POST" enctype="multipart/form-data">
<input type="hidden" name="mode" id="modeInput" value="editor">

<!-- Umumiy maydonlar -->
<div class="form-row mb-4" style="margin-top:20px">
    <div class="form-group" style="flex:2">
        <label>Shablon nomi <span class="required">*</span></label>
        <input type="text" name="name" id="tmplName"
               value="<?= e($_POST['name'] ?? '') ?>"
               placeholder="Masalan: Xizmat xati, Buyruq..." required>
    </div>
    <div class="form-group" style="flex:3">
        <label>Tavsif</label>
        <input type="text" name="description"
               value="<?= e($_POST['description'] ?? '') ?>"
               placeholder="Shablon haqida qisqacha...">
    </div>
</div>

<!-- EDITOR rejimi -->
<div id="panelEditor">
    <div class="editor-layout">
        <div class="editor-main">
            <div class="editor-toolbar-hint">
                <div class="hint-box">
                    <strong>Markerlar haqida:</strong>
                    Hujjatda o'zgaruvchan maydonlarni
                    <code>{{marker_nomi}}</code> ko'rinishida yozing.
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
                <h3>Aniqlangan markerlar</h3>
                <div id="markerList" class="marker-list-preview">
                    <p class="text-muted text-sm">Matn yozilganda markerlar bu yerda ko'rinadi</p>
                </div>
            </div>
            <div class="sidebar-card">
                <h3>Shablon ko'rinishi</h3>
                <p class="text-sm text-muted">Markerlar sariq rang bilan ajralib ko'rinadi</p>
                <div id="previewPane" class="template-preview-mini"></div>
            </div>
        </div>
    </div>
</div>

<!-- FILE rejimi -->
<div id="panelFile" style="display:none">
    <div class="tmpl-file-upload-area">
        <div class="tmpl-file-drop" id="fileDrop"
             onclick="document.getElementById('tmplFileInput').click()"
             ondragover="event.preventDefault();this.classList.add('dragover')"
             ondragleave="this.classList.remove('dragover')"
             ondrop="handleFileDrop(event)">
            <input type="file" name="tmpl_file" id="tmplFileInput" style="display:none"
                   accept=".doc,.docx,.odt,.xls,.xlsx,.ppt,.pptx,.pdf"
                   onchange="onTmplFileSelect(this)">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
                <line x1="12" y1="18" x2="12" y2="12"/>
                <line x1="9" y1="15" x2="15" y2="15"/>
            </svg>
            <p class="tmpl-drop-title">Word, Excel, PowerPoint yoki PDF fayl tanlang</p>
            <p class="tmpl-drop-sub">yoki shu yerga tashlang • .doc .docx .xls .xlsx .ppt .pptx .pdf</p>
        </div>

        <div id="tmplFilePreview" style="display:none" class="tmpl-file-preview-card">
            <div class="tmpl-fp-icon">
                <svg width="40" height="50" viewBox="0 0 40 50">
                    <rect width="40" height="50" rx="4" fill="#dbeafe"/>
                    <rect y="32" width="40" height="18" rx="0" fill="#2563eb"/>
                    <text x="4" y="47" font-family="Arial" font-size="10" fill="#fff" font-weight="bold" id="tmplExtLabel">DOCX</text>
                    <path d="M26 2 L40 16 L26 16 Z" fill="#bfdbfe"/>
                    <polyline points="26,2 26,16 40,16" fill="none" stroke="#93c5fd" stroke-width="1"/>
                </svg>
            </div>
            <div class="tmpl-fp-info">
                <div class="tmpl-fp-name" id="tmplFpName">—</div>
                <div class="tmpl-fp-size" id="tmplFpSize">—</div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="clearTmplFile()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                </svg>
                O'chirish
            </button>
        </div>

        <div class="tmpl-file-hint">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6b7280" stroke-width="2">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            Fayl yuklangandan so'ng uni shablonlar ro'yxatidan to'g'ridan-to'g'ri Microsoft Word da ochishingiz mumkin
        </div>
    </div>
</div>

</form>

<style>
.tmpl-mode-tabs { display:flex; gap:8px; margin-bottom:4px; }
.tmpl-mode-tab {
    display:flex; align-items:center; gap:7px; padding:9px 18px;
    border:2px solid #e5e7eb; border-radius:8px; background:#fff;
    font-size:14px; font-weight:500; cursor:pointer; color:#374151;
    transition:all .15s;
}
.tmpl-mode-tab.active { border-color:#2563eb; background:#eff6ff; color:#2563eb; }
.tmpl-file-upload-area { max-width:700px; }
.tmpl-file-drop {
    border:2px dashed #93c5fd; border-radius:12px; padding:48px 32px;
    text-align:center; cursor:pointer; background:#f0f7ff;
    transition:all .15s;
}
.tmpl-file-drop:hover, .tmpl-file-drop.dragover {
    border-color:#2563eb; background:#dbeafe;
}
.tmpl-drop-title { font-size:16px; font-weight:600; color:#1d4ed8; margin:16px 0 6px; }
.tmpl-drop-sub { font-size:12px; color:#6b7280; }
.tmpl-file-preview-card {
    display:flex; align-items:center; gap:16px; margin-top:16px;
    border:1px solid #bfdbfe; border-radius:10px; padding:16px 20px;
    background:#f0f7ff;
}
.tmpl-fp-icon { flex-shrink:0; }
.tmpl-fp-info { flex:1; }
.tmpl-fp-name { font-weight:600; font-size:14px; color:#1e3a5f; word-break:break-all; }
.tmpl-fp-size { font-size:12px; color:#6b7280; margin-top:4px; }
.tmpl-file-hint {
    display:flex; align-items:center; gap:6px; margin-top:14px;
    font-size:12px; color:#6b7280; background:#f9fafb;
    border-radius:8px; padding:10px 14px; border:1px solid #e5e7eb;
}
</style>

<script>
var quill;
document.addEventListener('DOMContentLoaded', function() {
    quill = new Quill('#quill-editor', {
        theme: 'snow',
        placeholder: 'Shablon mazmunini kiriting. {{marker}} ko\'rinishidagi markerlarni ishlatishingiz mumkin...',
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
    <?php if (!empty($_POST['content'])): ?>
    quill.root.innerHTML = <?= json_encode($_POST['content']) ?>;
    <?php endif; ?>
    quill.on('text-change', updateSidebar);
    updateSidebar();
});

function switchMode(mode) {
    document.getElementById('modeInput').value = mode;
    document.getElementById('panelEditor').style.display = mode === 'editor' ? '' : 'none';
    document.getElementById('panelFile').style.display   = mode === 'file'   ? '' : 'none';
    document.getElementById('tabEditor').classList.toggle('active', mode === 'editor');
    document.getElementById('tabFile').classList.toggle('active', mode === 'file');
}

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
    if (markers.length === 0) {
        list.innerHTML = '<p class="text-muted text-sm">Marker topilmadi</p>';
    } else {
        list.innerHTML = markers.map(function(k) {
            var label = labels[k] || k.replace(/_/g, ' ');
            return '<div class="marker-preview-item">'
                 + '<span class="marker-key">{{' + k + '}}</span>'
                 + '<span class="marker-label">' + label + '</span>'
                 + '</div>';
        }).join('');
    }
    var preview = html.replace(/\{\{([a-zA-Z0-9_]+)\}\}/g,
        '<mark class="marker-highlight">{{$1}}</mark>');
    document.getElementById('previewPane').innerHTML = preview;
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

function saveTemplate() {
    if (!document.getElementById('tmplName').value.trim()) {
        alert('Shablon nomini kiriting!');
        document.getElementById('tmplName').focus();
        return;
    }
    var mode = document.getElementById('modeInput').value;
    if (mode === 'editor') {
        document.getElementById('contentInput').value = quill ? quill.root.innerHTML : '';
    }
    document.getElementById('templateForm').submit();
}

/* === File upload === */
function onTmplFileSelect(input) {
    if (input.files.length) showTmplFile(input.files[0]);
}
function handleFileDrop(e) {
    e.preventDefault();
    document.getElementById('fileDrop').classList.remove('dragover');
    if (e.dataTransfer.files.length) {
        document.getElementById('tmplFileInput').files = e.dataTransfer.files;
        showTmplFile(e.dataTransfer.files[0]);
    }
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
    document.getElementById('tmplFileInput').value = '';
    document.getElementById('fileDrop').style.display = '';
    document.getElementById('tmplFilePreview').style.display = 'none';
}
</script>

<?php renderFooter(true); ?>
