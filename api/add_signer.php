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

$data       = json_decode(file_get_contents('php://input'), true);
$docId      = (int)($data['document_id'] ?? 0);
$userId     = (int)($data['user_id'] ?? 0);

if (!$docId || !$userId) {
    echo json_encode(['ok' => false, 'error' => 'Missing fields']);
    exit;
}

$db   = getDB();
$user = currentUser();

$check = $db->prepare("SELECT id FROM documents WHERE id = ? AND created_by = ?");
$check->execute([$docId, $user['id']]);
if (!$check->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit;
}

$dup = $db->prepare("SELECT id FROM document_signers WHERE document_id = ? AND user_id = ?");
$dup->execute([$docId, $userId]);
if ($dup->fetch()) {
    echo json_encode(['ok' => false, 'error' => 'Bu foydalanuvchi allaqachon qo\'shilgan']);
    exit;
}

$order = $db->prepare("SELECT COALESCE(MAX(sign_order),0)+1 FROM document_signers WHERE document_id = ?");
$order->execute([$docId]);
$nextOrder = $order->fetchColumn();

$stmt = $db->prepare(
    "INSERT INTO document_signers (document_id, user_id, sign_order) VALUES (?, ?, ?)"
);
$ok = $stmt->execute([$docId, $userId, $nextOrder]);

echo json_encode(['ok' => $ok]);
