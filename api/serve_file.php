<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$db = getDB();

if (!empty($_GET['token'])) {
    $tokenId = validateFileToken($_GET['token']);
    if (!$tokenId) { http_response_code(403); exit('Token yaroqsiz yoki muddati o\'tgan.'); }
    $id = $tokenId;
} else {
    requireLogin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { http_response_code(404); exit('Fayl topilmadi.'); }
}

$stmt = $db->prepare("SELECT file_path, file_orig_name FROM templates WHERE id = ?");
$stmt->execute([$id]);
$tmpl = $stmt->fetch();

if (!$tmpl || !$tmpl['file_path']) { http_response_code(404); exit('Fayl topilmadi.'); }

$filePath = __DIR__ . '/../uploads/templates/' . $tmpl['file_path'];
if (!file_exists($filePath)) { http_response_code(404); exit('Fayl diskda topilmadi.'); }

$origName = $tmpl['file_orig_name'] ?? $tmpl['file_path'];
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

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

$mime = $mimeMap[$ext] ?? 'application/octet-stream';

$disposition = isset($_GET['dl']) ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . rawurlencode($origName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
