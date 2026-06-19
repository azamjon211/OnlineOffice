<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db   = getDB();
$user = currentUser();

// Shablonlar
try {
    $templates = $db->query("SELECT id, name, file_path FROM templates ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $templates = [];
}
$preTemplate = (int)($_GET['template'] ?? $_POST['template_id'] ?? 0);

// Jurnallar DB dan olamiz, yo'q bo'lsa statik
try {
    $journals = $db->query("SELECT id, name FROM journals ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $journals = [
        ['id' => 1, 'name' => '01/Chiqish'],
        ['id' => 2, 'name' => '27ГГ'],
        ['id' => 3, 'name' => 'Чикувчи тест'],
    ];
}

// Hujjat sarlavhalari
try {
    $db->exec("CREATE TABLE IF NOT EXISTS `document_titles` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `name`       VARCHAR(255) NOT NULL,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $docTitles = $db->query("SELECT id, name FROM document_titles ORDER BY sort_order, id")->fetchAll();
} catch (Exception $e) {
    $docTitles = [];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $journal    = trim($_POST['doc_journal'] ?? '');
    $docNumber  = trim($_POST['doc_number'] ?? '');
    $docTitle   = trim($_POST['doc_title'] ?? '');
    $tmplId     = (int)($_POST['template_id'] ?? 0);

    if (!$journal) {
        $error = "Ro'yxatga olish jurnalini tanlang.";
    } elseif (!$docTitle) {
        $error = "Hujjat sarlavhasini tanlang yoki \"+\" tugmasi orqali yangi sarlavha qo'shing.";
    } else {
        $title   = $docTitle;
        $content = '';
        if ($tmplId) {
            $tStmt = $db->prepare("SELECT content FROM templates WHERE id = ?");
            $tStmt->execute([$tmplId]);
            $tContent = $tStmt->fetchColumn();
            if ($tContent) $content = $tContent;
        }
        $token = generateToken(32);
        $stmt = $db->prepare(
            "INSERT INTO documents (template_id, title, content, document_number, created_by, token)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tmplId ?: null, $title, $content, $docNumber, $user['id'], $token]);
        $docId = $db->lastInsertId();

        // Asosiy fayl yuklash
        if (!empty($_FILES['main_file']['name']) && $_FILES['main_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
            $origName = basename($_FILES['main_file']['name']);
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
            move_uploaded_file($_FILES['main_file']['tmp_name'], $uploadDir . $safeName);
            $db->prepare("UPDATE documents SET content = ? WHERE id = ?")
               ->execute(["<!-- main_file:{$safeName}|{$origName} -->" . $content, $docId]);
        }

        redirect(APP_URL . '/documents/edit.php?id=' . $docId);
    }
}

renderHeader('Yangi chiquvchi hujjat', true);
?>

<?php if ($error): ?>
<div class="alert alert-error" style="max-width:900px;margin-bottom:16px"><?= e($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="createForm">
<div class="co-page">

    <!-- ===== HEADER CARD ===== -->
    <div class="co-header-card">

        <!-- Row 1: Journal + Raqam -->
        <div class="co-header-row">
            <div class="co-field-wrap co-field-journal">
                <label class="co-field-label">Ro'yxatga olish jurnali<span class="req">*</span></label>
                <div class="co-select-wrap">
                    <select name="doc_journal" id="docJournal" class="co-select co-select-invalid" required>
                        <option value="">Ro'yxatga olish jurnali</option>
                        <?php foreach ($journals as $j): ?>
                        <option value="<?= e($j['name']) ?>"
                            <?= ($_POST['doc_journal'] ?? '') === $j['name'] ? 'selected' : '' ?>>
                            <?= e($j['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="co-select-arrow" width="16" height="16" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>
            </div>
            <div class="co-field-wrap co-field-number">
                <label class="co-field-label">Hujjat raqami</label>
                <input type="text" name="doc_number" id="docNumber"
                       class="co-input co-input-blue"
                       value="<?= e($_POST['doc_number'] ?? '') ?>"
                       placeholder="Hujjat raqami">
            </div>
        </div>

        <!-- Row 2: Yorliqlar -->
        <div class="co-tags-row">
            <span class="co-tags-label">Hujjat yorliqlari</span>
            <button type="button" class="co-tag-plus" onclick="addTag()" title="Yorliq qo'shish">+</button>
            <div id="tagList" class="co-tag-list"></div>
        </div>

        <!-- Row 3: Hujjat sarlavhasi -->
        <div class="co-create-block">
            <div class="co-create-label">ASOSIY MA'LUMOTLAR</div>
            <div class="co-field-wrap" style="width:100%">
                <label class="co-field-label">
                    Hujjat sarlavhasi<span class="req">*</span>
                </label>
                <div style="display:flex;gap:8px;align-items:center">
                    <div class="co-select-wrap" style="flex:1">
                        <select name="doc_title" id="docTitle"
                                class="co-select <?= empty($_POST['doc_title']) ? 'co-select-invalid' : 'co-select-valid' ?>"
                                required>
                            <option value="">— Sarlavhani tanlang —</option>
                            <?php foreach ($docTitles as $dt): ?>
                            <option value="<?= e($dt['name']) ?>"
                                <?= ($_POST['doc_title'] ?? '') === $dt['name'] ? 'selected' : '' ?>>
                                <?= e($dt['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="co-select-arrow" width="16" height="16" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                    <button type="button" id="addTitleBtn" onclick="openAddTitleModal()"
                            title="Yangi sarlavha qo'shish"
                            style="flex-shrink:0;width:36px;height:36px;border-radius:8px;border:1.5px dashed #2563eb;
                                   background:#eff6ff;color:#2563eb;font-size:20px;line-height:1;cursor:pointer;
                                   display:flex;align-items:center;justify-content:center;transition:background .15s">
                        +
                    </button>
                </div>
                <?php if (empty($docTitles)): ?>
                <div style="margin-top:6px;font-size:12px;color:#ef4444">
                    Hali sarlavha yo'q — "+" tugmasini bosib qo'shing.
                </div>
                <?php endif; ?>
            </div>

            <!-- Shablon tanlash -->
            <div class="co-field-wrap" style="width:100%;margin-top:12px">
                <label class="co-field-label">Shablon</label>
                <div style="display:flex;gap:8px;align-items:center">
                    <div class="co-select-wrap" style="flex:1">
                        <select id="templateSelect" class="co-select" onchange="onTemplateChange(this.value)">
                            <option value="">— Shablonsiz —</option>
                            <?php foreach ($templates as $t): ?>
                            <option value="<?= $t['id'] ?>"
                                <?= ($preTemplate === (int)$t['id']) ? 'selected' : '' ?>>
                                <?= e($t['name']) ?><?= $t['file_path'] ? ' [fayl]' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <svg class="co-select-arrow" width="16" height="16" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </div>
                    <button type="button" onclick="openNewTemplateModal()"
                            title="Yangi shablon qo'shish"
                            style="flex-shrink:0;width:36px;height:36px;border-radius:8px;border:1.5px dashed #2563eb;
                                   background:#eff6ff;color:#2563eb;font-size:20px;line-height:1;cursor:pointer;
                                   display:flex;align-items:center;justify-content:center;transition:background .15s">
                        +
                    </button>
                </div>
            </div>
        </div>

        <!-- Row 4: Asosiy fayl yuklash -->
        <div id="dropZoneWrap" class="co-drop-outer">
            <div class="co-drop-zone" id="dropZone"
                 onclick="document.getElementById('mainFileInput').click()"
                 ondragover="event.preventDefault();this.classList.add('dragover')"
                 ondragleave="this.classList.remove('dragover')"
                 ondrop="handleDrop(event)">
                <input type="file" name="main_file" id="mainFileInput"
                       style="display:none"
                       accept=".doc,.docx,.pdf,.odt,.xls,.xlsx"
                       onchange="onFileSelect(this)">
                <svg width="38" height="38" viewBox="0 0 24 24" fill="none"
                     stroke="#9ca3af" stroke-width="1.2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <line x1="12" y1="18" x2="12" y2="12"/>
                    <line x1="9" y1="15" x2="15" y2="15"/>
                </svg>
                <span class="co-drop-text">Asosiy faylni yuklash</span>
            </div>
        </div>

        <!-- Fayl yuklangandan keyin preview -->
        <div id="filePreviewWrap" class="co-file-preview-wrap" style="display:none">
            <div class="co-file-card">
                <div class="co-file-card-icon" id="fileIconWrap">
                    <div class="co-docx-icon">
                        <svg width="48" height="60" viewBox="0 0 48 60">
                            <rect width="48" height="60" rx="4" fill="#e8f0fe"/>
                            <rect y="38" width="48" height="22" rx="0" fill="#4285f4"/>
                            <rect y="36" width="48" height="6" rx="0" fill="#3367d6"/>
                            <text x="6" y="56" font-family="Arial" font-size="11"
                                  fill="#fff" font-weight="bold" id="fileExtLabel">DOCX</text>
                            <path d="M30 2 L48 20 L30 20 Z" fill="#c5d3f5"/>
                            <polyline points="30,2 30,20 48,20" fill="none" stroke="#a8b9f0" stroke-width="1"/>
                        </svg>
                    </div>
                </div>
                <div class="co-file-card-info">
                    <div class="co-file-info-row">
                        <span class="co-file-info-label">Fayl nomi</span>
                        <span class="co-file-info-val" id="previewName">—</span>
                    </div>
                    <div class="co-file-info-row">
                        <span class="co-file-info-label">Hajmi</span>
                        <span class="co-file-info-val" id="previewSize">—</span>
                    </div>
                    <div class="co-file-info-row">
                        <span class="co-file-info-label">Yaratilgan sanasi</span>
                        <span class="co-file-info-val" id="previewDate">—</span>
                    </div>
                    <div class="co-file-btn-row">
                        <button type="button" class="btn btn-primary btn-sm" id="openFileBtn"
                                onclick="openFileInEditor()">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                            </svg>
                            Ochish
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="clearMainFile()">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                <path d="M10 11v6"/><path d="M14 11v6"/>
                            </svg>
                            O'chirish
                        </button>
                    </div>
                </div>
                <!-- Qo'shimcha maydonlar (3-rasm) -->
                <div class="co-file-extra" id="fileExtra" style="display:none">
                    <div class="co-file-extra-row">
                        <div class="co-fe-field">
                            <label>Tashkilot guruhlaridan tanlash</label>
                            <input type="text" placeholder="Tashkilot guruhlaridan tanlash">
                        </div>
                        <div class="co-fe-field">
                            <label>Tanlangan tashkilotlar</label>
                            <div class="co-fe-tags" id="selectedOrgs"></div>
                        </div>
                    </div>
                    <div class="co-file-extra-row">
                        <input type="text" id="taskNameInput" placeholder="Tashkilot nomini kiriting">
                    </div>
                    <div class="co-file-extra-row co-fe-geo">
                        <div class="co-fe-field">
                            <label>Viloyat</label>
                            <select><option>Viloyat</option></select>
                        </div>
                        <div class="co-fe-field">
                            <label>Tuman</label>
                            <select><option>Tuman</option></select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- QO'SHIMCHA MA'LUMOTLAR bar -->
        <div class="co-extra-bar">
            <span class="co-extra-label">QO'SHIMCHA MA'LUMOTLAR</span>

            <div class="co-extra-tabs">
                <button type="button" class="co-extra-tab active" data-tab="ilovalar" onclick="switchTab(this,'ilovalar')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                    </svg>
                    Ilovalar
                </button>
                <button type="button" class="co-extra-tab" data-tab="qabul" onclick="switchTab(this,'qabul')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Qabul qiluvchilar
                </button>
                <button type="button" class="co-extra-tab" data-tab="aloqador" onclick="switchTab(this,'aloqador')">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                    </svg>
                    Aloqador hujjatlar
                </button>
            </div>

            <button type="submit" class="co-save-btn">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="16 12 12 8 8 12"/>
                    <line x1="12" y1="16" x2="12" y2="8"/>
                </svg>
                Saqlash
            </button>

            <div class="co-check-group">
                <label class="co-toggle-wrap" title="XDFU / DSP">
                    <div class="co-toggle" id="xdfuToggle" onclick="toggleXdfu(this)">
                        <span class="co-toggle-knob"></span>
                    </div>
                    <span class="co-check-text">XDFU / DSP</span>
                    <input type="hidden" name="xdfu" id="xdfuVal" value="0">
                </label>
                <label class="co-check-wrap">
                    <input type="checkbox" name="no_qr" class="co-checkbox">
                    <span class="co-check-text">QR kodsiz yaratish</span>
                </label>
                <label class="co-check-wrap">
                    <input type="checkbox" name="nazorat" id="nazoratCb" class="co-checkbox"
                           onchange="toggleDeadline(this)">
                    <span class="co-check-text">Nazoratga olish</span>
                </label>
            </div>
        </div>

        <!-- Tab kontent panellari -->
        <div id="tab-ilovalar" class="co-tab-panel">
            <div class="co-attach-zone" onclick="document.getElementById('attachInput').click()">
                <input type="file" id="attachInput" name="attachments[]" multiple style="display:none"
                       onchange="addAttachments(this)">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#9ca3af" stroke-width="1.5">
                    <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                </svg>
                <span>Ilova faylini tanlang yoki shu yerga tashlang</span>
            </div>
            <div id="attachList"></div>
        </div>

        <div id="tab-qabul" class="co-tab-panel" style="display:none">
            <div class="co-recipients-box">
                <input type="text" class="co-search-inp" placeholder="Qabul qiluvchi qidirish..."
                       oninput="filterRecipients(this.value)">
                <div class="co-recip-list" id="recipList">
                    <?php
                    $users = $db->query("SELECT id, name, position FROM users ORDER BY name")->fetchAll();
                    foreach ($users as $u): ?>
                    <label class="co-recip-row">
                        <input type="checkbox" name="recipients[]" value="<?= $u['id'] ?>">
                        <div class="co-recip-av"><?= mb_substr($u['name'],0,1,'UTF-8') ?></div>
                        <div>
                            <div class="co-recip-name"><?= e($u['name']) ?></div>
                            <div class="co-recip-pos"><?= e($u['position'] ?? '') ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div id="tab-aloqador" class="co-tab-panel" style="display:none">
            <button type="button" class="btn btn-outline btn-sm" style="margin-bottom:10px"
                    onclick="openLinkedModal()">
                + Hujjat qidirish va biriktirish
            </button>
            <div id="linkedList"></div>
        </div>

        <!-- Topshiriq muddati (nazorat checkboxida ko'rinadi) -->
        <div id="deadlineRow" class="co-deadline-row" style="display:none">
            <label class="co-field-label">Topshiriq muddati</label>
            <input type="date" name="deadline" class="co-input">
        </div>

    </div><!-- /co-header-card -->
</div><!-- /co-page -->
<input type="hidden" name="template_id" id="tmplId" value="<?= $preTemplate ?>">
</form>

<!-- ===== BIRIKTIRILGAN HUJJAT MODAL ===== -->
<div id="linkedModal" class="co-overlay" style="display:none" onclick="closeLinkedModal(event)">
    <div class="co-modal" onclick="event.stopPropagation()">
        <div class="co-modal-hd">
            <span>Biriktirilgan hujjat</span>
            <button type="button" class="co-modal-x" onclick="closeLinkedModal()">&times;</button>
        </div>
        <div class="co-modal-bd">
            <div class="co-linked-srch">
                <input type="text" id="lsInput" placeholder="Hujjat raqamini kiriting*"
                       oninput="searchLinked(this.value)">
                <button type="button" class="co-srch-btn"
                        onclick="searchLinked(document.getElementById('lsInput').value)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </button>
            </div>
            <div style="overflow-x:auto">
            <table class="co-ltable">
                <thead>
                    <tr>
                        <th>Kirish raqami</th>
                        <th>Chiqish raqami</th>
                        <th>Chiqish sanasi</th>
                        <th>Hujjat turi</th>
                        <th>Qisqacha mazmuni</th>
                        <th>Fayllar</th>
                    </tr>
                </thead>
                <tbody id="lsResults">
                    <tr><td colspan="6" class="co-ltable-empty">Hujjatlar mavjud emas</td></tr>
                </tbody>
            </table>
            </div>
        </div>
        <div class="co-modal-ft">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeLinkedModal()">Bekor qilish</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="confirmLinked()">Saqlash</button>
        </div>
    </div>
</div>

<script>
/* ===== TEMPLATE SELECT ===== */
function onTemplateChange(id) {
    document.getElementById('tmplId').value = id || '0';
}

/* ===== SELECT styling ===== */
document.getElementById('docJournal').addEventListener('change', function() {
    this.classList.toggle('co-select-invalid', !this.value);
    this.classList.toggle('co-select-valid', !!this.value);
});
var docTitleEl = document.getElementById('docTitle');
if (docTitleEl) {
    docTitleEl.addEventListener('change', function() {
        this.classList.toggle('co-select-invalid', !this.value);
        this.classList.toggle('co-select-valid', !!this.value);
    });
}

/* ===== TAGS ===== */
var tags = [];
function addTag() {
    var n = prompt('Yorliq nomini kiriting:');
    if (!n || !n.trim()) return;
    tags.push(n.trim());
    renderTags();
}
function removeTag(i) { tags.splice(i,1); renderTags(); }
function renderTags() {
    document.getElementById('tagList').innerHTML = tags.map(function(t,i){
        return '<span class="co-tag-chip">' + t +
               '<button type="button" onclick="removeTag('+i+')">&times;</button></span>';
    }).join('');
}

/* ===== MAIN FILE ===== */
var currentFile = null;
var fileObjectURL = null;

function onFileSelect(input) {
    if (!input.files.length) return;
    setFile(input.files[0]);
}
function handleDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').classList.remove('dragover');
    if (e.dataTransfer.files.length) setFile(e.dataTransfer.files[0]);
}
function setFile(file) {
    currentFile = file;
    if (fileObjectURL) URL.revokeObjectURL(fileObjectURL);
    fileObjectURL = URL.createObjectURL(file);

    var ext = file.name.split('.').pop().toUpperCase();
    document.getElementById('fileExtLabel').textContent = ext;

    document.getElementById('previewName').textContent = file.name;
    document.getElementById('previewSize').textContent = (file.size/1024/1024).toFixed(2) + ' mb';

    var now = new Date();
    var months = ['yanvar','fevral','mart','aprel','may','iyun',
                  'iyul','avgust','sentabr','oktabr','noyabr','dekabr'];
    document.getElementById('previewDate').textContent =
        now.getDate() + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() +
        ' ' + now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');

    document.getElementById('dropZoneWrap').style.display = 'none';
    document.getElementById('filePreviewWrap').style.display = '';
}
function clearMainFile() {
    currentFile = null;
    if (fileObjectURL) { URL.revokeObjectURL(fileObjectURL); fileObjectURL = null; }
    document.getElementById('mainFileInput').value = '';
    document.getElementById('dropZoneWrap').style.display = '';
    document.getElementById('filePreviewWrap').style.display = 'none';
}
function openFileInEditor() {
    if (!fileObjectURL) { alert("Fayl topilmadi."); return; }
    // Faylni yangi tabda ochish (brauzer Word/PDF ni ochishi uchun)
    window.open(fileObjectURL, '_blank');
}

/* ===== TABS ===== */
function switchTab(btn, tabId) {
    document.querySelectorAll('.co-extra-tab').forEach(function(b){ b.classList.remove('active'); });
    document.querySelectorAll('.co-tab-panel').forEach(function(p){ p.style.display='none'; });
    btn.classList.add('active');
    document.getElementById('tab-'+tabId).style.display = '';
}

/* ===== XDFU TOGGLE ===== */
function toggleXdfu(el) {
    el.classList.toggle('on');
    document.getElementById('xdfuVal').value = el.classList.contains('on') ? '1' : '0';
}

/* ===== NAZORAT DEADLINE ===== */
function toggleDeadline(cb) {
    document.getElementById('deadlineRow').style.display = cb.checked ? '' : 'none';
}

/* ===== ILOVALAR ===== */
var attachFiles = [];
function addAttachments(input) {
    for (var i=0; i<input.files.length; i++) attachFiles.push(input.files[i]);
    renderAttach();
}
function removeAttach(i) { attachFiles.splice(i,1); renderAttach(); }
function renderAttach() {
    var list = document.getElementById('attachList');
    if (!attachFiles.length) { list.innerHTML=''; return; }
    list.innerHTML = attachFiles.map(function(f,i){
        var ext = f.name.split('.').pop().toUpperCase();
        var size = (f.size/1024).toFixed(0)+' KB';
        return '<div class="co-attach-row">'+
               '<span class="co-attach-ext">'+ext+'</span>'+
               '<span class="co-attach-name">'+f.name+'</span>'+
               '<span class="co-attach-sz">'+size+'</span>'+
               '<button type="button" class="co-attach-del" onclick="removeAttach('+i+')" title="O\'chirish">'+
               '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">'+
               '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>'+
               '</svg></button></div>';
    }).join('');
}

/* ===== RECIPIENTS ===== */
function filterRecipients(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.co-recip-row').forEach(function(r){
        var n = r.querySelector('.co-recip-name').textContent.toLowerCase();
        r.style.display = n.includes(q) ? '' : 'none';
    });
}

/* ===== LINKED DOCS ===== */
var selectedLinked = null;
function openLinkedModal() {
    selectedLinked = null;
    document.getElementById('linkedModal').style.display = 'flex';
    searchLinked('');
}
function closeLinkedModal(e) {
    if (!e || e.target===document.getElementById('linkedModal'))
        document.getElementById('linkedModal').style.display = 'none';
}
function searchLinked(q) {
    var tbody = document.getElementById('lsResults');
    tbody.innerHTML = '<tr><td colspan="6" class="co-ltable-empty">Qidirilmoqda...</td></tr>';
    fetch('<?= APP_URL ?>/api/search_documents.php?q='+encodeURIComponent(q))
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (!data.length) {
                tbody.innerHTML='<tr><td colspan="6" class="co-ltable-empty">Hujjatlar mavjud emas</td></tr>';
                return;
            }
            tbody.innerHTML = data.map(function(d){
                var dt = d.created_at ? d.created_at.substr(0,10) : '—';
                return '<tr class="co-lrow" onclick="selectLinked(this,'+JSON.stringify(d).replace(/"/g,'&quot;')+')">' +
                    '<td>'+(d.document_number||'—')+'</td>'+
                    '<td>'+(d.document_number||'—')+'</td>'+
                    '<td>'+dt+'</td>'+
                    '<td>Chiquvchi xat</td>'+
                    '<td>'+(d.title||'—')+'</td>'+
                    '<td>—</td></tr>';
            }).join('');
        })
        .catch(function(){
            tbody.innerHTML='<tr><td colspan="6" class="co-ltable-empty">Hujjatlar mavjud emas</td></tr>';
        });
}
function selectLinked(row, doc) {
    document.querySelectorAll('.co-lrow').forEach(function(r){ r.classList.remove('sel'); });
    row.classList.add('sel');
    selectedLinked = doc;
}
function confirmLinked() {
    if (!selectedLinked) { closeLinkedModal(); return; }
    var list = document.getElementById('linkedList');
    list.innerHTML = '<div class="co-linked-chip">'+
        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2">'+
        '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>'+
        '<polyline points="14 2 14 8 20 8"/></svg>'+
        '<span>'+(selectedLinked.title||'Hujjat')+' — №'+(selectedLinked.document_number||'—')+'</span>'+
        '<button type="button" onclick="clearLinked()">×</button>'+
        '<input type="hidden" name="linked_doc_id" value="'+selectedLinked.id+'">'+
        '</div>';
    closeLinkedModal();
}
function clearLinked() {
    selectedLinked = null;
    document.getElementById('linkedList').innerHTML = '';
}

/* ===== SARLAVHA QO'SHISH MODAL ===== */
function openAddTitleModal() {
    document.getElementById('addTitleModal').style.display = 'flex';
    document.getElementById('newTitleInput').value = '';
    document.getElementById('newTitleInput').focus();
    document.getElementById('addTitleErr').textContent = '';
}
function closeAddTitleModal() {
    document.getElementById('addTitleModal').style.display = 'none';
}
function saveNewTitle() {
    var inp  = document.getElementById('newTitleInput');
    var name = inp.value.trim();
    var errEl = document.getElementById('addTitleErr');
    if (!name) { errEl.textContent = 'Nomni kiriting'; return; }
    var btn = document.getElementById('saveTitleBtn');
    btn.disabled = true;
    btn.textContent = 'Saqlanmoqda...';
    var fd = new FormData();
    fd.append('name', name);
    fetch('<?= APP_URL ?>/api/add_document_title.php', { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            btn.textContent = 'Saqlash';
            if (!data.ok) { errEl.textContent = data.error || 'Xatolik'; return; }
            var sel = document.getElementById('docTitle');
            var opt = document.createElement('option');
            opt.value = data.name;
            opt.textContent = data.name;
            opt.selected = true;
            sel.appendChild(opt);
            sel.classList.remove('co-select-invalid');
            sel.classList.add('co-select-valid');
            closeAddTitleModal();
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = 'Saqlash';
            errEl.textContent = 'Server bilan aloqa yo\'q';
        });
}
document.getElementById('newTitleInput') && document.getElementById('newTitleInput').addEventListener('keydown', function(e){
    if (e.key === 'Enter') { e.preventDefault(); saveNewTitle(); }
});
</script>

<!-- ===== SARLAVHA QO'SHISH MODAL ===== -->
<div id="addTitleModal" class="co-overlay" style="display:none" onclick="if(event.target===this)closeAddTitleModal()">
    <div class="co-modal" style="max-width:420px;width:100%" onclick="event.stopPropagation()">
        <div class="co-modal-hd">
            <span>Yangi sarlavha qo'shish</span>
            <button type="button" class="co-modal-x" onclick="closeAddTitleModal()">&times;</button>
        </div>
        <div class="co-modal-bd" style="padding:20px 24px">
            <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px">
                Sarlavha nomi
            </label>
            <input type="text" id="newTitleInput" maxlength="255"
                   placeholder="Masalan: Buyruq, Ariza, Xizmat xati..."
                   style="width:100%;padding:9px 12px;border:1.5px solid #d1d5db;border-radius:8px;
                          font-size:14px;outline:none;box-sizing:border-box;transition:border-color .15s"
                   onfocus="this.style.borderColor='#2563eb'"
                   onblur="this.style.borderColor='#d1d5db'">
            <div id="addTitleErr" style="color:#ef4444;font-size:12px;margin-top:6px;min-height:16px"></div>
        </div>
        <div class="co-modal-ft">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeAddTitleModal()">Bekor qilish</button>
            <button type="button" id="saveTitleBtn" class="btn btn-primary btn-sm" onclick="saveNewTitle()">Saqlash</button>
        </div>
    </div>
</div>

<!-- ===== YANGI SHABLON MODAL ===== -->
<div id="newTmplModal" class="co-overlay" style="display:none"
     onclick="if(event.target===this)closeNewTemplateModal()">
    <div class="co-modal" style="max-width:960px;width:95%;max-height:90vh;display:flex;flex-direction:column;overflow:hidden"
         onclick="event.stopPropagation()">
        <div class="co-modal-hd">
            <span>Yangi shablon yaratish</span>
            <button type="button" class="co-modal-x" onclick="closeNewTemplateModal()">&times;</button>
        </div>
        <div class="co-modal-bd" style="flex:1;overflow-y:auto;padding:20px 24px">
            <div id="ntErr" style="color:#ef4444;font-size:13px;margin-bottom:10px;display:none"></div>

            <!-- Rejim tabs -->
            <div class="tmpl-mode-tabs" style="margin-bottom:16px">
                <button type="button" class="tmpl-mode-tab active" id="ntTabEditor" onclick="ntSwitchMode('editor')">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                    Matn muharriri
                </button>
                <button type="button" class="tmpl-mode-tab" id="ntTabFile" onclick="ntSwitchMode('file')">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                    Word/Office fayl yuklash
                </button>
            </div>

            <!-- Nomi + Tavsif -->
            <div class="form-row mb-4">
                <div class="form-group" style="flex:2">
                    <label>Shablon nomi <span style="color:#ef4444">*</span></label>
                    <input type="text" id="ntName" placeholder="Masalan: Xizmat xati, Buyruq..."
                           style="width:100%;padding:9px 12px;border:1.5px solid #d1d5db;border-radius:8px;
                                  font-size:14px;outline:none;box-sizing:border-box;transition:border-color .15s"
                           onfocus="this.style.borderColor='#2563eb'" onblur="this.style.borderColor='#d1d5db'">
                </div>
                <div class="form-group" style="flex:3">
                    <label>Tavsif</label>
                    <input type="text" id="ntDesc" placeholder="Shablon haqida qisqacha..."
                           style="width:100%;padding:9px 12px;border:1.5px solid #d1d5db;border-radius:8px;
                                  font-size:14px;outline:none;box-sizing:border-box;transition:border-color .15s"
                           onfocus="this.style.borderColor='#2563eb'" onblur="this.style.borderColor='#d1d5db'">
                </div>
            </div>

            <!-- EDITOR paneli -->
            <div id="ntPanelEditor">
                <div class="editor-layout">
                    <div class="editor-main">
                        <div class="editor-toolbar-hint">
                            <div class="hint-box">
                                <strong>Markerlar:</strong>
                                <div class="marker-examples">
                                    <span class="marker-chip" onclick="ntInsertMarker('document_number')">{{document_number}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('date')">{{date}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('full_name')">{{full_name}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('position')">{{position}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('organization')">{{organization}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('full_name_2')">{{full_name_2}}</span>
                                    <span class="marker-chip" onclick="ntInsertMarker('position_2')">{{position_2}}</span>
                                </div>
                            </div>
                        </div>
                        <div id="nt-quill-editor" style="min-height:300px"></div>
                    </div>
                    <div class="editor-sidebar">
                        <div class="sidebar-card">
                            <h3>Aniqlangan markerlar</h3>
                            <div id="ntMarkerList" class="marker-list-preview">
                                <p class="text-muted text-sm">Matn yozilganda markerlar bu yerda ko'rinadi</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FILE paneli -->
            <div id="ntPanelFile" style="display:none">
                <div class="tmpl-file-upload-area">
                    <div class="tmpl-file-drop" id="ntFileDrop"
                         onclick="document.getElementById('ntFileInput').click()"
                         ondragover="event.preventDefault();this.classList.add('dragover')"
                         ondragleave="this.classList.remove('dragover')"
                         ondrop="ntHandleFileDrop(event)">
                        <input type="file" id="ntFileInput" style="display:none"
                               accept=".doc,.docx,.odt,.xls,.xlsx,.ppt,.pptx,.pdf"
                               onchange="ntShowFile(this)">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="12" y1="18" x2="12" y2="12"/>
                            <line x1="9" y1="15" x2="15" y2="15"/>
                        </svg>
                        <p class="tmpl-drop-title">Word, Excel, PowerPoint yoki PDF fayl tanlang</p>
                        <p class="tmpl-drop-sub">yoki shu yerga tashlang • .doc .docx .xls .xlsx .ppt .pptx .pdf</p>
                    </div>
                    <div id="ntFilePreview" style="display:none" class="tmpl-file-preview-card">
                        <div class="tmpl-fp-icon">
                            <svg width="40" height="50" viewBox="0 0 40 50">
                                <rect width="40" height="50" rx="4" fill="#dbeafe"/>
                                <rect y="32" width="40" height="18" rx="0" fill="#2563eb"/>
                                <text x="4" y="47" font-family="Arial" font-size="10" fill="#fff"
                                      font-weight="bold" id="ntFpExt">DOCX</text>
                            </svg>
                        </div>
                        <div class="tmpl-fp-info">
                            <div class="tmpl-fp-name" id="ntFpName">—</div>
                            <div class="tmpl-fp-size" id="ntFpSize">—</div>
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="ntClearFile()">O'chirish</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="co-modal-ft">
            <button type="button" class="btn btn-outline btn-sm" onclick="closeNewTemplateModal()">Bekor qilish</button>
            <button type="button" id="ntSaveBtn" class="btn btn-primary btn-sm" onclick="saveNewTemplate()">Saqlash</button>
        </div>
    </div>
</div>

<style>
.tmpl-mode-tabs { display:flex; gap:8px; }
.tmpl-mode-tab {
    display:flex; align-items:center; gap:7px; padding:9px 18px;
    border:2px solid #e5e7eb; border-radius:8px; background:#fff;
    font-size:14px; font-weight:500; cursor:pointer; color:#374151; transition:all .15s;
}
.tmpl-mode-tab.active { border-color:#2563eb; background:#eff6ff; color:#2563eb; }
.tmpl-file-upload-area { max-width:100%; }
.tmpl-file-drop {
    border:2px dashed #93c5fd; border-radius:12px; padding:48px 32px;
    text-align:center; cursor:pointer; background:#f0f7ff; transition:all .15s;
}
.tmpl-file-drop:hover, .tmpl-file-drop.dragover { border-color:#2563eb; background:#dbeafe; }
.tmpl-drop-title { font-size:16px; font-weight:600; color:#1d4ed8; margin:16px 0 6px; }
.tmpl-drop-sub { font-size:12px; color:#6b7280; }
.tmpl-file-preview-card {
    display:flex; align-items:center; gap:16px; margin-top:16px;
    border:1px solid #bfdbfe; border-radius:10px; padding:16px 20px; background:#f0f7ff;
}
.tmpl-fp-info { flex:1; }
.tmpl-fp-name { font-weight:600; font-size:14px; color:#1e3a5f; word-break:break-all; }
.tmpl-fp-size { font-size:12px; color:#6b7280; margin-top:4px; }
</style>

<script>
var tmplQuill = null;
var ntMode = 'editor';

function openNewTemplateModal() {
    document.getElementById('newTmplModal').style.display = 'flex';
    document.getElementById('ntErr').style.display = 'none';
    document.getElementById('ntName').value = '';
    document.getElementById('ntDesc').value = '';
    ntSwitchMode('editor');
    if (!tmplQuill && typeof Quill !== 'undefined') {
        tmplQuill = new Quill('#nt-quill-editor', {
            theme: 'snow',
            placeholder: 'Shablon mazmunini kiriting...',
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
        tmplQuill.on('text-change', ntUpdateMarkers);
    } else if (tmplQuill) {
        tmplQuill.setText('');
        ntUpdateMarkers();
    }
}

function closeNewTemplateModal() {
    document.getElementById('newTmplModal').style.display = 'none';
}

function ntSwitchMode(mode) {
    ntMode = mode;
    document.getElementById('ntPanelEditor').style.display = mode === 'editor' ? '' : 'none';
    document.getElementById('ntPanelFile').style.display   = mode === 'file'   ? '' : 'none';
    document.getElementById('ntTabEditor').classList.toggle('active', mode === 'editor');
    document.getElementById('ntTabFile').classList.toggle('active', mode === 'file');
}

function ntUpdateMarkers() {
    var html = tmplQuill ? tmplQuill.root.innerHTML : '';
    var seen = {}, markers = [], re = /\{\{([a-zA-Z0-9_]+)\}\}/g, m;
    while ((m = re.exec(html)) !== null) {
        if (!seen[m[1]]) { seen[m[1]] = true; markers.push(m[1]); }
    }
    var list = document.getElementById('ntMarkerList');
    if (markers.length === 0) {
        list.innerHTML = '<p class="text-muted text-sm">Marker topilmadi</p>';
    } else {
        list.innerHTML = markers.map(function(k) {
            return '<div class="marker-preview-item"><span class="marker-key">{{' + k + '}}</span></div>';
        }).join('');
    }
}

function ntInsertMarker(name) {
    if (!tmplQuill) return;
    tmplQuill.focus();
    var range = tmplQuill.getSelection();
    var idx = (range && range.index >= 0) ? range.index : tmplQuill.getLength() - 1;
    if (idx < 0) idx = 0;
    tmplQuill.insertText(idx, '{{' + name + '}}');
    tmplQuill.setSelection(idx + name.length + 4);
    ntUpdateMarkers();
}

function ntShowFile(input) {
    if (!input.files.length) return;
    var file = input.files[0];
    document.getElementById('ntFpExt').textContent = file.name.split('.').pop().toUpperCase();
    document.getElementById('ntFpName').textContent = file.name;
    document.getElementById('ntFpSize').textContent = (file.size / 1024).toFixed(0) + ' KB';
    document.getElementById('ntFileDrop').style.display = 'none';
    document.getElementById('ntFilePreview').style.display = 'flex';
}

function ntHandleFileDrop(e) {
    e.preventDefault();
    document.getElementById('ntFileDrop').classList.remove('dragover');
    if (e.dataTransfer.files.length) {
        document.getElementById('ntFileInput').files = e.dataTransfer.files;
        ntShowFile(document.getElementById('ntFileInput'));
    }
}

function ntClearFile() {
    document.getElementById('ntFileInput').value = '';
    document.getElementById('ntFileDrop').style.display = '';
    document.getElementById('ntFilePreview').style.display = 'none';
}

function saveNewTemplate() {
    var name  = document.getElementById('ntName').value.trim();
    var errEl = document.getElementById('ntErr');
    if (!name) { errEl.textContent = 'Shablon nomini kiriting'; errEl.style.display = ''; return; }

    var btn = document.getElementById('ntSaveBtn');
    btn.disabled = true;
    btn.textContent = 'Saqlanmoqda...';

    var fd = new FormData();
    fd.append('name', name);
    fd.append('description', document.getElementById('ntDesc').value.trim());
    fd.append('mode', ntMode);

    if (ntMode === 'editor') {
        fd.append('content', tmplQuill ? tmplQuill.root.innerHTML : '');
    } else {
        var fi = document.getElementById('ntFileInput');
        if (fi.files.length) fd.append('tmpl_file', fi.files[0]);
    }

    fetch('<?= APP_URL ?>/api/create_template.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            btn.textContent = 'Saqlash';
            if (!data.ok) { errEl.textContent = data.error || 'Xatolik'; errEl.style.display = ''; return; }
            var sel = document.getElementById('templateSelect');
            var opt = document.createElement('option');
            opt.value = data.id;
            opt.textContent = data.name;
            opt.selected = true;
            sel.appendChild(opt);
            document.getElementById('tmplId').value = data.id;
            closeNewTemplateModal();
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = 'Saqlash';
            errEl.textContent = 'Server bilan aloqa yo\'q';
            errEl.style.display = '';
        });
}
</script>

<?php renderFooter(); ?>
