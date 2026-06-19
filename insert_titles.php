<?php
require_once __DIR__ . '/includes/db.php';
$db = getDB();

$existing = $db->query("SELECT COUNT(*) FROM document_titles")->fetchColumn();
if ($existing == 0) {
    $titles = [
        'Buyruq', 'Farmoyish', 'Xizmat xati', 'Axborot xati',
        'Tushuntirish xati', 'Ariza', "Yo'llanma", 'Hisobot', 'Shartnoma', 'Qaror'
    ];
    $ins = $db->prepare("INSERT INTO document_titles (name, sort_order) VALUES (?, ?)");
    foreach ($titles as $i => $t) {
        $ins->execute([$t, $i]);
    }
    echo count($titles) . " ta sarlavha qo'shildi.";
} else {
    echo "Allaqachon $existing ta sarlavha bor.";
}
