<?php
require_once __DIR__ . '/../includes/db.php';
$db = getDB();

$done = [];
$errs = [];

// document_titles jadvali
try {
    $db->exec("CREATE TABLE IF NOT EXISTS `document_titles` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `name`       VARCHAR(255) NOT NULL,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done[] = 'document_titles jadvali tayyor';
} catch (Exception $e) { $errs[] = $e->getMessage(); }

// journals jadvali (agar yo'q bo'lsa)
try {
    $db->exec("CREATE TABLE IF NOT EXISTS `journals` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `name`       VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $done[] = 'journals jadvali tayyor';
} catch (Exception $e) { $errs[] = $e->getMessage(); }

// Namuna sarlavhalar (bo'sh bo'lsa qo'shamiz)
$cnt = $db->query("SELECT COUNT(*) FROM document_titles")->fetchColumn();
if ($cnt == 0) {
    $samples = [
        'Buyruq',
        'Farmoyish',
        'Xizmat xati',
        'Axborot xati',
        'Tushuntirish xati',
        'Ariza',
        'Yo\'llanma',
        'Hisobot',
    ];
    $ins = $db->prepare("INSERT INTO document_titles (name, sort_order) VALUES (?, ?)");
    foreach ($samples as $i => $s) {
        $ins->execute([$s, $i]);
    }
    $done[] = count($samples) . ' ta namuna sarlavha qo\'shildi';
}

header('Content-Type: text/plain; charset=utf-8');
foreach ($done as $d) echo "OK: $d\n";
foreach ($errs as $e) echo "XATO: $e\n";
echo "\nMigratsiya tugadi.";
