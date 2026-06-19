<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db = getDB();

$db->exec("CREATE TABLE IF NOT EXISTS `document_titles` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(255) NOT NULL,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $error = 'Sarlavha nomini kiriting.';
        } else {
            $max = $db->query("SELECT COALESCE(MAX(sort_order),0) FROM document_titles")->fetchColumn();
            $db->prepare("INSERT INTO document_titles (name, sort_order) VALUES (?, ?)")
               ->execute([$name, $max + 1]);
            $success = '"' . e($name) . '" qo\'shildi.';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $db->prepare("DELETE FROM document_titles WHERE id = ?")->execute([$id]);
            $success = 'O\'chirildi.';
        }
    }
}

$titles = $db->query("SELECT * FROM document_titles ORDER BY sort_order, id")->fetchAll();

renderHeader('Hujjat sarlavhalari');
?>
<style>
.dt-wrap { max-width: 640px; }
.dt-wrap h1 { font-size:22px; font-weight:700; color:#1e293b; margin-bottom:4px; }
.dt-wrap .sub { color:#64748b; font-size:14px; margin-bottom:24px; }
.dt-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; margin-bottom:20px; }
.dt-add { display:flex; gap:10px; padding:16px 20px; border-bottom:1px solid #f1f5f9; }
.dt-add input {
    flex:1; padding:9px 13px; border:1.5px solid #d1d5db;
    border-radius:8px; font-size:14px; outline:none;
}
.dt-add input:focus { border-color:#2563eb; }
.dt-add button {
    padding:9px 20px; background:#2563eb; color:#fff;
    border:none; border-radius:8px; font-size:14px; cursor:pointer; white-space:nowrap;
}
.dt-add button:hover { background:#1d4ed8; }
.dt-item {
    display:flex; align-items:center; gap:12px;
    padding:11px 20px; border-bottom:1px solid #f8fafc;
}
.dt-item:last-child { border-bottom:none; }
.dt-num {
    width:26px; height:26px; background:#f1f5f9; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-size:12px; font-weight:600; color:#64748b; flex-shrink:0;
}
.dt-name { flex:1; font-size:15px; color:#1e293b; font-weight:500; }
.dt-del {
    background:none; border:none; cursor:pointer; color:#ef4444;
    padding:4px 8px; border-radius:6px; opacity:.6; transition:opacity .15s;
}
.dt-del:hover { opacity:1; background:#fee2e2; }
.dt-empty { padding:32px 20px; text-align:center; color:#94a3b8; font-size:14px; }
.dt-actions { padding:16px 20px; display:flex; gap:10px; }
.alert-s { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; border-radius:8px; padding:10px 16px; margin-bottom:14px; font-size:14px; }
.alert-e { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:8px; padding:10px 16px; margin-bottom:14px; font-size:14px; }
</style>

<div class="dt-wrap">
    <h1>Hujjat sarlavhalari</h1>
    <p class="sub">Hujjat yaratishda dropdown da ko'rinadigan sarlavhalar</p>

    <?php if ($success): ?><div class="alert-s"><?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert-e"><?= e($error) ?></div><?php endif; ?>

    <div class="dt-card">
        <!-- Qo'shish -->
        <form method="POST" class="dt-add">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Sarlavha nomi (masalan: Buyruq, Ariza...)" autofocus required maxlength="255">
            <button type="submit">+ Qo'shish</button>
        </form>

        <!-- Ro'yxat -->
        <?php if (empty($titles)): ?>
        <div class="dt-empty">Hali sarlavha yo'q. Yuqoridagi forma orqali qo'shing.</div>
        <?php else: ?>
        <?php foreach ($titles as $i => $t): ?>
        <div class="dt-item">
            <div class="dt-num"><?= $i + 1 ?></div>
            <div class="dt-name"><?= e($t['name']) ?></div>
            <form method="POST" onsubmit="return confirm('O\'chirasizmi?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="dt-del" title="O'chirish">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    </svg>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <div class="dt-actions">
            <a href="<?= APP_URL ?>/documents/create.php" class="btn btn-primary btn-sm">← Hujjat yaratish</a>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
