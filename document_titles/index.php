<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/layout.php';

requireLogin();
$db = getDB();

// Jadval yo'q bo'lsa yaratamiz
$db->exec("CREATE TABLE IF NOT EXISTS `document_titles` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(255) NOT NULL,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$error   = '';
$success = '';

// POST: qo'shish
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $error = 'Sarlavha nomini kiriting.';
        } else {
            $maxOrder = $db->query("SELECT COALESCE(MAX(sort_order),0) FROM document_titles")->fetchColumn();
            $db->prepare("INSERT INTO document_titles (name, sort_order) VALUES (?, ?)")
               ->execute([$name, $maxOrder + 1]);
            $success = '"' . e($name) . '" sarlavhasi qo\'shildi.';
        }

    } elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $db->prepare("DELETE FROM document_titles WHERE id = ?")->execute([$id]);
            $success = 'Sarlavha o\'chirildi.';
        }

    } elseif ($_POST['action'] === 'reorder') {
        $ids = $_POST['order'] ?? [];
        foreach ($ids as $pos => $tid) {
            $db->prepare("UPDATE document_titles SET sort_order = ? WHERE id = ?")
               ->execute([(int)$pos, (int)$tid]);
        }
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
        exit;
    }
}

$titles = $db->query("SELECT * FROM document_titles ORDER BY sort_order, id")->fetchAll();

renderHeader('Hujjat sarlavhalari');
?>

<style>
.dt-page { max-width: 700px; margin: 0 auto; }
.dt-page h1 { font-size: 22px; font-weight: 700; margin-bottom: 6px; color: #1e293b; }
.dt-page .sub { color: #64748b; font-size: 14px; margin-bottom: 24px; }

.dt-add-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 24px;
    margin-bottom: 24px;
}
.dt-add-row { display: flex; gap: 10px; align-items: center; }
.dt-add-row input {
    flex: 1;
    padding: 9px 14px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
    transition: border-color .15s;
}
.dt-add-row input:focus { border-color: #2563eb; }
.dt-add-row button {
    padding: 9px 20px;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    cursor: pointer;
    white-space: nowrap;
    transition: background .15s;
}
.dt-add-row button:hover { background: #1d4ed8; }

.dt-list-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
}
.dt-list-hd {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.dt-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 20px;
    border-bottom: 1px solid #f8fafc;
    transition: background .1s;
}
.dt-item:last-child { border-bottom: none; }
.dt-item:hover { background: #f8fafc; }

.dt-drag-handle {
    color: #cbd5e1;
    cursor: grab;
    flex-shrink: 0;
    display: flex;
    align-items: center;
}
.dt-drag-handle:active { cursor: grabbing; }

.dt-num {
    width: 26px;
    height: 26px;
    background: #f1f5f9;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    flex-shrink: 0;
}
.dt-name {
    flex: 1;
    font-size: 15px;
    color: #1e293b;
    font-weight: 500;
}
.dt-del-btn {
    background: none;
    border: none;
    cursor: pointer;
    color: #ef4444;
    padding: 4px 8px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    opacity: .6;
    transition: opacity .15s, background .15s;
}
.dt-del-btn:hover { opacity: 1; background: #fee2e2; }

.dt-empty {
    padding: 40px 20px;
    text-align: center;
    color: #94a3b8;
    font-size: 14px;
}

.alert-success {
    background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;
    border-radius: 8px; padding: 10px 16px; margin-bottom: 16px; font-size: 14px;
}
.alert-error {
    background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;
    border-radius: 8px; padding: 10px 16px; margin-bottom: 16px; font-size: 14px;
}
</style>

<div class="dt-page">
    <h1>Hujjat sarlavhalari</h1>
    <p class="sub">Hujjat yaratishda dropdown sifatida ko'rsatiladigan sarlavhalar ro'yxati</p>

    <?php if ($success): ?>
    <div class="alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Yangi sarlavha qo'shish -->
    <div class="dt-add-card">
        <form method="POST" class="dt-add-row">
            <input type="hidden" name="action" value="add">
            <input type="text" name="name" placeholder="Sarlavha nomini kiriting (masalan: Buyruq, Ariza...)"
                   autofocus required maxlength="255">
            <button type="submit">+ Qo'shish</button>
        </form>
    </div>

    <!-- Sarlavhalar ro'yxati -->
    <div class="dt-list-card">
        <div class="dt-list-hd">
            <span>Sarlavha nomi</span>
            <span><?= count($titles) ?> ta</span>
        </div>
        <?php if (empty($titles)): ?>
        <div class="dt-empty">
            Hali sarlavha yo'q. Yuqoridagi forma orqali qo'shing.
        </div>
        <?php else: ?>
        <div id="sortableList">
        <?php foreach ($titles as $i => $t): ?>
        <div class="dt-item" data-id="<?= $t['id'] ?>">
            <div class="dt-drag-handle" title="Tartibni o'zgartirish">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="8" y1="6" x2="21" y2="6"/>
                    <line x1="8" y1="12" x2="21" y2="12"/>
                    <line x1="8" y1="18" x2="21" y2="18"/>
                    <line x1="3" y1="6" x2="3.01" y2="6"/>
                    <line x1="3" y1="12" x2="3.01" y2="12"/>
                    <line x1="3" y1="18" x2="3.01" y2="18"/>
                </svg>
            </div>
            <div class="dt-num"><?= $i + 1 ?></div>
            <div class="dt-name"><?= e($t['name']) ?></div>
            <form method="POST" onsubmit="return confirm('\'<?= e($t['name']) ?>\' sarlavhasini o\'chirasizmi?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="dt-del-btn" title="O'chirish">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6"/><path d="M14 11v6"/>
                    </svg>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Drag-and-drop tartib o'zgartirish
(function() {
    var list = document.getElementById('sortableList');
    if (!list) return;
    var dragging = null;

    list.querySelectorAll('.dt-item').forEach(function(item) {
        item.setAttribute('draggable', 'true');
        item.addEventListener('dragstart', function(e) {
            dragging = item;
            setTimeout(function(){ item.style.opacity = '0.4'; }, 0);
        });
        item.addEventListener('dragend', function() {
            item.style.opacity = '';
            saveOrder();
        });
        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            var bounding = item.getBoundingClientRect();
            var offset   = bounding.y + bounding.height / 2;
            if (e.clientY - offset < 0) {
                list.insertBefore(dragging, item);
            } else {
                list.insertBefore(dragging, item.nextSibling);
            }
            // Raqamlarni yangilaymiz
            list.querySelectorAll('.dt-num').forEach(function(n, i){ n.textContent = i + 1; });
        });
    });

    function saveOrder() {
        var ids = [];
        list.querySelectorAll('.dt-item').forEach(function(item) {
            ids.push(item.getAttribute('data-id'));
        });
        var fd = new FormData();
        fd.append('action', 'reorder');
        ids.forEach(function(id, i){ fd.append('order[' + i + ']', id); });
        fetch(window.location.pathname, { method: 'POST', body: fd });
    }
})();
</script>

<?php renderFooter(); ?>
