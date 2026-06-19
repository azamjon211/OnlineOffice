<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/docx_helper.php';
requireLogin();

$id  = (int)($_GET['id'] ?? 0);
$db  = getDB();
$doc = $db->prepare("SELECT * FROM documents WHERE id = ?");
$doc->execute([$id]);
$doc = $doc->fetch();

header('Content-Type: text/plain; charset=UTF-8');

if (!$doc) { echo "Hujjat topilmadi: id=$id"; exit; }

echo "=== Hujjat (id=$id) ===\n";
echo "template_id : " . var_export($doc['template_id'], true) . "\n";
echo "content len : " . strlen((string)$doc['content']) . "\n";
echo "content (100): " . substr((string)$doc['content'], 0, 100) . "\n\n";

// main_file tekshirish
$mainFileSafe = null;
if (preg_match('/^<!--\s*main_file:([^|>]+)\|[^>]+-->/', (string)$doc['content'], $mf)) {
    $mainFileSafe = trim($mf[1]);
}
echo "main_file_safe: " . var_export($mainFileSafe, true) . "\n";

if ($mainFileSafe) {
    $p = __DIR__ . '/../uploads/' . $mainFileSafe;
    echo "main_file path: $p\n";
    echo "main_file exists: " . (file_exists($p) ? 'HA' : "YO'Q") . "\n";
    $ext = strtolower(pathinfo($mainFileSafe, PATHINFO_EXTENSION));
    echo "ext: $ext\n";
    if (in_array($ext, ['docx','odt']) && file_exists($p)) {
        $r = docx_to_html($p);
        echo "docx_to_html error: " . var_export($r['error'], true) . "\n";
        echo "docx_to_html html (200): " . substr($r['html'], 0, 200) . "\n";
    }
}

if (!empty($doc['template_id'])) {
    echo "\n=== Template (id={$doc['template_id']}) ===\n";
    $tmpl = $db->prepare("SELECT id, name, file_path FROM templates WHERE id = ?");
    $tmpl->execute([$doc['template_id']]);
    $tmpl = $tmpl->fetch();
    echo "template: " . var_export($tmpl, true) . "\n";
    if ($tmpl && !empty($tmpl['file_path'])) {
        $tp = __DIR__ . '/../uploads/templates/' . $tmpl['file_path'];
        echo "template file: $tp\n";
        echo "template file exists: " . (file_exists($tp) ? 'HA' : "YO'Q") . "\n";
        if (file_exists($tp)) {
            $r = docx_to_html($tp);
            echo "docx_to_html error: " . var_export($r['error'], true) . "\n";
            echo "docx_to_html html (200): " . substr($r['html'], 0, 200) . "\n";
        }
    }
}
