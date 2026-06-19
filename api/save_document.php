<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

startSession();
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id      = (int)($data['id'] ?? 0);
$title   = trim($data['title'] ?? '');
$number  = trim($data['document_number'] ?? '');
$content = $data['content'] ?? '';

if (!$id || !$title) {
    echo json_encode(['ok' => false, 'error' => 'Missing fields']);
    exit;
}

$db   = getDB();
$user = currentUser();

$check = $db->prepare("SELECT id, status FROM documents WHERE id = ? AND created_by = ?");
$check->execute([$id, $user['id']]);
$docRow = $check->fetch();
if (!$docRow) {
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}
if ($docRow['status'] === 'signed') {
    echo json_encode(['ok' => false, 'error' => 'Imzolangan hujjatni tahrirlash mumkin emas']);
    exit;
}

$stmt = $db->prepare(
    "UPDATE documents SET title = ?, document_number = ?, content = ? WHERE id = ?"
);
$ok = $stmt->execute([$title, $number, $content, $id]);

echo json_encode(['ok' => $ok]);
