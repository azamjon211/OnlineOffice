<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

header('Content-Type: application/json; charset=utf-8');

$name = trim($_POST['name'] ?? '');
if ($name === '') {
    echo json_encode(['ok' => false, 'error' => 'Sarlavha nomini kiriting']);
    exit;
}

$db = getDB();

$db->exec("CREATE TABLE IF NOT EXISTS `document_titles` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `name`       VARCHAR(255) NOT NULL,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$maxOrder = $db->query("SELECT COALESCE(MAX(sort_order),0) FROM document_titles")->fetchColumn();
$db->prepare("INSERT INTO document_titles (name, sort_order) VALUES (?, ?)")
   ->execute([$name, $maxOrder + 1]);

echo json_encode(['ok' => true, 'id' => $db->lastInsertId(), 'name' => $name]);
