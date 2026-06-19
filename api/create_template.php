<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

requireLogin();
$db   = getDB();
$user = currentUser();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$name        = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? '');
$content     = $_POST['content'] ?? '';
$mode        = $_POST['mode'] ?? 'editor';

if (!$name) {
    echo json_encode(['ok' => false, 'error' => 'Shablon nomi majburiy.']);
    exit;
}

if ($mode === 'file') {
    if (empty($_FILES['tmpl_file']['name']) || $_FILES['tmpl_file']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['ok' => false, 'error' => 'Shablon faylini tanlang.']);
        exit;
    }
    $allowed  = ['doc','docx','odt','xls','xlsx','ppt','pptx','pdf'];
    $origName = basename($_FILES['tmpl_file']['name']);
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        echo json_encode(['ok' => false, 'error' => 'Faqat Word, Excel, PowerPoint yoki PDF fayllar ruxsat etiladi.']);
        exit;
    }
    $uploadDir = __DIR__ . '/../uploads/templates/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
    $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
    move_uploaded_file($_FILES['tmpl_file']['tmp_name'], $uploadDir . $safeName);

    $stmt = $db->prepare(
        "INSERT INTO templates (name, description, content, file_path, file_orig_name, created_by)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$name, $description, '', $safeName, $origName, $user['id']]);
} else {
    if (!$content) {
        echo json_encode(['ok' => false, 'error' => 'Shablon mazmuni majburiy.']);
        exit;
    }
    $stmt = $db->prepare(
        "INSERT INTO templates (name, description, content, created_by) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$name, $description, $content, $user['id']]);
}

$newId = (int)$db->lastInsertId();
echo json_encode(['ok' => true, 'id' => $newId, 'name' => $name]);
