<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) exit('id parametri kerak');

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$id]);
$tmpl = $stmt->fetch();

if (!$tmpl) exit('Shablon topilmadi');

$filePath = __DIR__ . '/../uploads/templates/' . $tmpl['file_path'];

header('Content-Type: text/plain; charset=UTF-8');

echo "=== Debug: file_editor ===\n\n";
echo "PHP versiyasi: " . PHP_VERSION . "\n";
echo "Fayl yo'li: {$filePath}\n";
echo "Fayl mavjud: " . (file_exists($filePath) ? 'HA' : "YO'Q") . "\n";
echo "Fayl hajmi: " . (file_exists($filePath) ? filesize($filePath) . ' bytes' : '—') . "\n";
echo "ZipArchive mavjud: " . (class_exists('ZipArchive') ? 'HA' : "YO'Q") . "\n";

if (file_exists($filePath) && class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    $res = $zip->open($filePath);
    echo "ZipArchive::open() natijasi: " . ($res === true ? 'true (muvaffaqiyat)' : "xato kodi: {$res}") . "\n";

    if ($res === true) {
        echo "ZIP ichidagi fayllar soni: " . $zip->numFiles . "\n";
        $hasDoc = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            echo "  [{$i}] {$name}\n";
            if ($name === 'word/document.xml') $hasDoc = true;
        }
        echo "word/document.xml bor: " . ($hasDoc ? 'HA' : "YO'Q") . "\n";

        if ($hasDoc) {
            $xml = $zip->getFromName('word/document.xml');
            echo "word/document.xml hajmi: " . strlen($xml) . " bytes\n";
            echo "XML boshi (500 belgi):\n" . substr($xml, 0, 500) . "\n";
        }
        $zip->close();
    }
}
