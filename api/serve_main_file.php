<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$db    = getDB();
$docId = (int)($_GET['doc_id'] ?? 0);
if (!$docId) { http_response_code(400); exit('doc_id parametri kerak'); }

$stmt = $db->prepare("SELECT content FROM documents WHERE id = ?");
$stmt->execute([$docId]);
$row = $stmt->fetch();
if (!$row) { http_response_code(404); exit('Hujjat topilmadi'); }

$content = (string)$row['content'];
if (!preg_match('/^<!--\s*main_file:([^|>]+)\|([^>]+)-->/', $content, $m)) {
    http_response_code(404);
    exit('Bu hujjatda yuklangan fayl yo\'q');
}

$safeName = trim($m[1]);
$origName = trim($m[2]);
$filePath = __DIR__ . '/../uploads/' . $safeName;

if (!file_exists($filePath)) {
    http_response_code(404);
    exit('Fayl diskda topilmadi');
}

$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$mimeMap = [
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'doc'  => 'application/msword',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'xls'  => 'application/vnd.ms-excel',
    'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'ppt'  => 'application/vnd.ms-powerpoint',
    'odt'  => 'application/vnd.oasis.opendocument.text',
    'pdf'  => 'application/pdf',
];
$mime        = $mimeMap[$ext] ?? 'application/octet-stream';
$disposition = isset($_GET['dl']) ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($origName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
