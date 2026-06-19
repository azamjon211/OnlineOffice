<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();
$db = getDB();
$q = trim($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];
if ($q) {
    $where[] = '(title LIKE ? OR document_number LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql = "SELECT id, title, document_number, created_at, status FROM documents
        WHERE " . implode(' AND ', $where) . "
        ORDER BY created_at DESC LIMIT 20";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($docs);
