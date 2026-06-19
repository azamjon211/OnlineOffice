<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();
header('Content-Type: application/json');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { echo json_encode(['error' => 'invalid_id']); exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT id FROM templates WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) { echo json_encode(['error' => 'not_found']); exit; }

echo json_encode(['token' => generateFileToken($id)]);
