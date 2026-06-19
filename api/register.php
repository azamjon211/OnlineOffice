<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

startSession();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$data     = json_decode(file_get_contents('php://input'), true);
$name     = trim($data['name'] ?? '');
$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$position = trim($data['position'] ?? '');

if (!$name || !$email || !$password) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'name, email va password majburiy']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Email formati noto\'g\'ri']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Parol kamida 6 ta belgi bo\'lishi kerak']);
    exit;
}

if (!register($name, $email, $password, $position)) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => 'Bu email allaqachon ro\'yxatdan o\'tgan']);
    exit;
}

login($email, $password);
$user = currentUser();

echo json_encode([
    'ok'   => true,
    'user' => [
        'id'       => $user['id'],
        'name'     => $user['name'],
        'email'    => $user['email'],
        'position' => $user['position'],
        'role'     => $user['role'],
    ],
]);
