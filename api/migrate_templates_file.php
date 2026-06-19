<?php
require_once __DIR__ . '/../includes/db.php';
$db = getDB();

$done = [];
$errs = [];

$cols = $db->query("SHOW COLUMNS FROM templates")->fetchAll(PDO::FETCH_COLUMN);

if (!in_array('file_path', $cols)) {
    try {
        $db->exec("ALTER TABLE templates ADD COLUMN file_path VARCHAR(500) DEFAULT NULL AFTER content");
        $done[] = 'file_path ustuni qo\'shildi';
    } catch (Exception $e) { $errs[] = $e->getMessage(); }
} else {
    $done[] = 'file_path — mavjud';
}

if (!in_array('file_orig_name', $cols)) {
    try {
        $db->exec("ALTER TABLE templates ADD COLUMN file_orig_name VARCHAR(255) DEFAULT NULL AFTER file_path");
        $done[] = 'file_orig_name ustuni qo\'shildi';
    } catch (Exception $e) { $errs[] = $e->getMessage(); }
} else {
    $done[] = 'file_orig_name — mavjud';
}

header('Content-Type: text/plain; charset=utf-8');
foreach ($done as $d) echo "OK: $d\n";
foreach ($errs as $e) echo "XATO: $e\n";
echo "\nMigratsiya tugadi.";
