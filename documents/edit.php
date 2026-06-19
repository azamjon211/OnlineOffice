<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/docx_helper.php';

requireLogin();
$db   = getDB();
$user = currentUser();
$id   = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare(
    "SELECT d.*, u.name as author FROM documents d
     LEFT JOIN users u ON d.created_by = u.id WHERE d.id = ?"
);
$stmt->execute([$id]);
$doc = $stmt->fetch();
if (!$doc) {
    flash('error', 'Hujjat topilmadi.');
    redirect(APP_URL . '/documents');
}

// Kontent yuklash: main_file upload yoki file-template dan
$docContent = (string)$doc['content'];

// main_file comment borligini tekshirish (<!-- main_file:safe|orig -->)
$mainFileSafe = null;
$mainFileOrig = null;
$mainFileExt  = null;
if (preg_match('/^<!--\s*main_file:([^|>]+)\|([^>]+)-->/', $docContent, $_mf)) {
    $mainFileSafe = trim($_mf[1]);
    $mainFileOrig = trim($_mf[2]);
    $mainFileExt  = strtolower(pathinfo($mainFileSafe, PATHINFO_EXTENSION));
}

// Comment dan keyingi matnni olib tekshiramiz
$_afterComment = preg_replace('/^<!--[^>]+-->\s*/s', '', $docContent);
$_isEmpty      = empty(trim(strip_tags($_afterComment)));
$_fileStatus   = null; // 'ok' | 'missing' | 'not_docx' | 'convert_failed'

if ($_isEmpty) {
    // 1. main_file .docx / .odt bo'lsa — uni yuklash
    if ($mainFileSafe) {
        $_mfPath = __DIR__ . '/../uploads/' . $mainFileSafe;
        if (!file_exists($_mfPath)) {
            $_fileStatus = 'missing';
        } elseif (!in_array($mainFileExt, ['docx', 'odt'])) {
            $_fileStatus = 'not_docx';
        } else {
            $_r = docx_to_html($_mfPath);
            if (!empty($_r['html']) && $_r['html'] !== '<p></p>') {
                $docContent  = $_r['html'];
                $_isEmpty    = false;
                $_fileStatus = 'ok';
            } else {
                $_fileStatus = 'convert_failed';
            }
        }
    }

    // 2. Hali bo'sh bo'lsa — template file_path dan yuklash
    if ($_isEmpty && !empty($doc['template_id'])) {
        $_tStmt = $db->prepare("SELECT file_path FROM templates WHERE id = ?");
        $_tStmt->execute([$doc['template_id']]);
        $_tmplRow = $_tStmt->fetch();
        if ($_tmplRow && !empty($_tmplRow['file_path'])) {
            $_tPath = __DIR__ . '/../uploads/templates/' . $_tmplRow['file_path'];
            if (file_exists($_tPath)) {
                $_r = docx_to_html($_tPath);
                if (!empty($_r['html']) && $_r['html'] !== '<p></p>') {
                    $docContent = $_r['html'];
                    $_isEmpty   = false;
                }
            }
        }
    }
}

// Agar kontent hali ham komment bo'lsa — editorga bo'sh string beramiz
if ($mainFileSafe && preg_match('/^<!--\s*main_file:/', $docContent)) {
    $docContent = '';
}

$signers = $db->prepare(
    "SELECT ds.*, u.name, u.email, u.position FROM document_signers ds
     JOIN users u ON ds.user_id = u.id
     WHERE ds.document_id = ? ORDER BY ds.sign_order"
);
$signers->execute([$id]);
$signers = $signers->fetchAll();

renderHeader($doc['title'], true);
?>
<div class="doc-editor-header">
    <div class="doc-editor-header-left">
        <a href="<?= APP_URL ?>/documents" class="back-link">←</a>
        <div class="doc-title-wrap">
            <input type="text" id="docTitle" value="<?= e($doc['title']) ?>"
                   class="doc-title-input" placeholder="Hujjat sarlavhasi...">
            <div class="doc-meta">
                <input type="text" id="docNumber" value="<?= e($doc['document_number']) ?>"
                       class="doc-number-input" placeholder="Raqam...">
                <?= statusBadge($doc['status']) ?>
                <span class="text-muted text-sm"><?= timeAgo($doc['updated_at']) ?> saqlangan</span>
            </div>
        </div>
    </div>
    <div class="doc-editor-header-right">
        <span id="saveStatus" class="save-status"></span>
        <?php if ($doc['status'] !== 'signed'): ?>
        <button onclick="saveDoc()" class="btn btn-outline btn-sm" id="saveBtn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 12 7 12 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Saqlash
        </button>
        <?php endif; ?>
        <a href="<?= APP_URL ?>/documents/view.php?token=<?= $doc['token'] ?>" target="_blank"
           class="btn btn-outline btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Ko'rish
        </a>
        <?php if ($doc['status'] === 'draft'): ?>
        <a href="<?= APP_URL ?>/documents/sign.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            Imzolash
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="doc-editor-layout">
    <div class="doc-editor-main">
        <?php if ($_fileStatus === 'missing'): ?>
        <div class="alert alert-warning" style="margin-bottom:12px">
            ⚠ Yuklangan fayl serverda topilmadi (<strong><?= e($mainFileOrig ?? $mainFileSafe) ?></strong>).
            Matnni quyida yozing yoki yangi hujjat yarating.
        </div>
        <?php elseif ($_fileStatus === 'not_docx'): ?>
        <div class="alert alert-warning" style="margin-bottom:12px">
            ⚠ <strong><?= e($mainFileOrig ?? $mainFileSafe) ?></strong> formati (.<?= e($mainFileExt) ?>)
            to'g'ridan-to'g'ri tahrirlanmaydi. Faylni yuklab oling va shu yerda matn yozing.
        </div>
        <?php elseif ($_fileStatus === 'convert_failed'): ?>
        <div class="alert alert-warning" style="margin-bottom:12px">
            ⚠ <strong><?= e($mainFileOrig ?? $mainFileSafe) ?></strong> faylidan matn olib bo'lmadi.
            Faylni yuklab oling yoki matnni shu yerda yozing.
        </div>
        <?php endif; ?>
        <div class="doc-paper">
            <div id="quill-editor"><?= $docContent ?></div>
        </div>
    </div>

    <div class="doc-editor-sidebar">
        <div class="sidebar-card">
            <h3>Hujjat ma'lumotlari</h3>
            <div class="doc-info-list">
                <div class="doc-info-item">
                    <span class="doc-info-label">Muallif</span>
                    <span><?= e($doc['author']) ?></span>
                </div>
                <div class="doc-info-item">
                    <span class="doc-info-label">Yaratilgan</span>
                    <span><?= date('d.m.Y H:i', strtotime($doc['created_at'])) ?></span>
                </div>
                <div class="doc-info-item">
                    <span class="doc-info-label">Status</span>
                    <span><?= statusBadge($doc['status']) ?></span>
                </div>
            </div>
        </div>

        <div class="sidebar-card">
            <div class="sidebar-card-header">
                <h3>Imzochilar</h3>
                <?php if ($doc['status'] !== 'signed'): ?>
                <button onclick="showAddSigner()" class="icon-btn icon-btn-primary" title="Imzochi qo'shish">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </button>
                <?php endif; ?>
            </div>

            <?php if (empty($signers)): ?>
            <p class="text-sm text-muted">Imzochi qo'shilmagan</p>
            <?php else: ?>
            <div class="signers-list">
                <?php foreach ($signers as $signer): ?>
                <div class="signer-item">
                    <div class="signer-avatar"><?= mb_substr($signer['name'], 0, 1) ?></div>
                    <div class="signer-info">
                        <span class="signer-name"><?= e($signer['name']) ?></span>
                        <span class="signer-pos"><?= e($signer['position'] ?? '') ?></span>
                    </div>
                    <div>
                        <?php if ($signer['status'] === 'signed'): ?>
                        <span class="badge badge-signed">✓</span>
                        <?php elseif ($signer['status'] === 'rejected'): ?>
                        <span class="badge badge-rejected">✗</span>
                        <?php else: ?>
                        <span class="badge badge-pending">•••</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div id="addSignerForm" style="display:none;margin-top:12px">
                <select id="signerSelect" class="form-control">
                    <option value="">Foydalanuvchi tanlang...</option>
                    <?php
                    $users = $db->query("SELECT id, name, position FROM users ORDER BY name")->fetchAll();
                    foreach ($users as $u):
                    ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['name']) ?> <?= $u['position'] ? '('.$u['position'].')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display:flex;gap:8px;margin-top:8px">
                    <button onclick="addSigner()" class="btn btn-primary btn-sm" style="flex:1">Qo'shish</button>
                    <button onclick="hideAddSigner()" class="btn btn-outline btn-sm">Bekor</button>
                </div>
            </div>
        </div>

        <?php if ($mainFileSafe): ?>
        <div class="sidebar-card">
            <h3>Asosiy fayl</h3>
            <div class="doc-info-list">
                <div class="doc-info-item" style="align-items:flex-start;flex-direction:column;gap:6px">
                    <span class="doc-info-label">Fayl nomi</span>
                    <span style="word-break:break-all;font-size:13px"><?= e($mainFileOrig ?? $mainFileSafe) ?></span>
                </div>
                <?php if ($mainFileExt): ?>
                <div class="doc-info-item">
                    <span class="doc-info-label">Turi</span>
                    <span style="text-transform:uppercase"><?= e($mainFileExt) ?></span>
                </div>
                <?php endif; ?>
            </div>
            <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
                <a href="<?= APP_URL ?>/api/serve_main_file.php?doc_id=<?= $id ?>&dl=1"
                   class="btn btn-outline btn-sm">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Yuklab olish
                </a>
                <?php if (in_array($mainFileExt, ['docx','odt']) && $_fileStatus !== 'ok'): ?>
                <a href="<?= APP_URL ?>/documents/edit.php?id=<?= $id ?>&reload=1"
                   class="btn btn-outline btn-sm" title="Fayldan qayta yuklash">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 4 23 10 17 10"/>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                    </svg>
                    Qayta yuklash
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($doc['status'] !== 'draft'): ?>
        <div class="sidebar-card">
            <h3>QR Kod</h3>
            <p class="text-sm text-muted">Hujjatni ko'rish uchun skaner qiling</p>
            <div id="qrcode" style="margin-top:12px;text-align:center"></div>
            <div style="margin-top:8px;text-align:center">
                <a href="<?= APP_URL ?>/documents/view.php?token=<?= $doc['token'] ?>"
                   class="text-sm link-more" target="_blank">Havolani ochish</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($doc['status'] !== 'draft'): ?>
<script src="<?= qrcodeJsUrl() ?>" onerror="window.__qrFailed=true"></script>
<script>
(function() {
    var url = '<?= APP_URL ?>/documents/view.php?token=<?= $doc['token'] ?>';
    var el  = document.getElementById('qrcode');
    if (!el) return;
    if (window.__qrFailed || typeof QRCode === 'undefined') {
        el.innerHTML = '<a href="' + url + '" target="_blank" style="font-size:11px;word-break:break-all;color:#2563eb">Havolani ochish ↗</a>';
        return;
    }
    el.innerHTML = '';
    new QRCode(el, { text: url, width: 160, height: 160, correctLevel: QRCode.CorrectLevel.M });
})();
</script>
<?php endif; ?>

<script>
var quill = new Quill('#quill-editor', {
    theme: 'snow',
    modules: {
        toolbar: [
            [{ header: [1, 2, 3, 4, false] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ script: 'sub'}, { script: 'super' }],
            [{ color: [] }, { background: [] }],
            [{ font: [] }],
            [{ size: ['small', false, 'large', 'huge'] }],
            [{ align: [] }],
            [{ list: 'ordered' }, { list: 'bullet' }, { list: 'check' }],
            [{ indent: '-1' }, { indent: '+1' }],
            ['blockquote', 'code-block'],
            ['link', 'image'],
            ['clean']
        ]
    }
    <?php if ($doc['status'] === 'signed'): ?>,
    readOnly: true
    <?php endif; ?>
});

var docSigned = <?= $doc['status'] === 'signed' ? 'true' : 'false' ?>;
var saveTimer = null;
if (!docSigned) {
    quill.on('text-change', function() {
        document.getElementById('saveStatus').textContent = 'Saqlanmagan...';
        document.getElementById('saveStatus').className = 'save-status unsaved';
        clearTimeout(saveTimer);
        saveTimer = setTimeout(autoSave, 3000);
    });
}

function autoSave() {
    if (!docSigned) saveDoc(true);
}

function saveDoc(auto) {
    var data = {
        id: <?= $id ?>,
        title: document.getElementById('docTitle').value,
        document_number: document.getElementById('docNumber').value,
        content: quill.root.innerHTML
    };
    fetch('<?= APP_URL ?>/api/save_document.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) {
            document.getElementById('saveStatus').textContent = 'Saqlandi ✓';
            document.getElementById('saveStatus').className = 'save-status saved';
        } else {
            document.getElementById('saveStatus').textContent = 'Xato!';
            document.getElementById('saveStatus').className = 'save-status error';
        }
    })
    .catch(function() {
        document.getElementById('saveStatus').textContent = 'Xato!';
        document.getElementById('saveStatus').className = 'save-status error';
    });
}

function showAddSigner() {
    document.getElementById('addSignerForm').style.display = 'block';
}
function hideAddSigner() {
    document.getElementById('addSignerForm').style.display = 'none';
}

function addSigner() {
    var userId = document.getElementById('signerSelect').value;
    if (!userId) { alert('Foydalanuvchini tanlang!'); return; }
    fetch('<?= APP_URL ?>/api/add_signer.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ document_id: <?= $id ?>, user_id: userId })
    })
    .then(function(r) { return r.json(); })
    .then(function(res) {
        if (res.ok) location.reload();
        else alert(res.error || 'Xato yuz berdi');
    });
}
</script>

<?php renderFooter(true); ?>
