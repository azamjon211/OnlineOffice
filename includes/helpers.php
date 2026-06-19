<?php
function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function extractMarkers(string $content): array {
    preg_match_all('/\{\{([a-zA-Z0-9_]+)\}\}/', $content, $matches);
    return array_unique($matches[1]);
}

function replaceMarkers(string $content, array $values): string {
    foreach ($values as $key => $value) {
        $content = str_replace('{{' . $key . '}}', htmlspecialchars($value), $content);
    }
    return $content;
}

function markerLabel(string $marker): string {
    $labels = [
        'document_number' => 'Hujjat raqami',
        'date'            => 'Sana',
        'city'            => 'Shahar',
        'full_name'       => 'Ism Familiya',
        'position'        => 'Lavozim',
        'organization'    => 'Tashkilot nomi',
        'subject'         => 'Mavzu',
        'content'         => 'Mazmun',
    ];
    foreach ($labels as $key => $label) {
        if (str_contains($marker, $key)) return $label;
    }
    // auto-label numbered variants: full_name_1 → Ism Familiya 1
    $clean = str_replace('_', ' ', $marker);
    return ucfirst($clean);
}

function markerType(string $marker): string {
    if (str_contains($marker, 'date')) return 'date';
    if (str_contains($marker, 'content') || str_contains($marker, 'text')) return 'textarea';
    return 'text';
}

function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);
    if ($diff->y > 0) return $diff->y . ' yil oldin';
    if ($diff->m > 0) return $diff->m . ' oy oldin';
    if ($diff->d > 0) return $diff->d . ' kun oldin';
    if ($diff->h > 0) return $diff->h . ' soat oldin';
    if ($diff->i > 0) return $diff->i . ' daqiqa oldin';
    return 'Hozirgina';
}

function statusBadge(string $status): string {
    $map = [
        'draft'   => ['Qoralama',   'badge-draft'],
        'pending' => ['Kutilmoqda', 'badge-pending'],
        'signed'  => ['Imzolangan', 'badge-signed'],
        'rejected'=> ['Rad etildi', 'badge-rejected'],
    ];
    [$label, $class] = $map[$status] ?? [$status, 'badge-draft'];
    return "<span class=\"badge {$class}\">{$label}</span>";
}

function qrcodeJsUrl(): string {
    $local = __DIR__ . '/../assets/js/qrcode.min.js';
    return file_exists($local)
        ? APP_URL . '/assets/js/qrcode.min.js'
        : 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
}

function generateFileToken(int $id): string {
    $expiry  = time() + 120;
    $payload = $id . ':' . $expiry;
    $sig     = hash_hmac('sha256', $payload, FILE_TOKEN_SECRET);
    return base64_encode($payload . ':' . $sig);
}

function validateFileToken(string $token): ?int {
    $decoded = base64_decode($token, true);
    if (!$decoded) return null;
    $lastColon = strrpos($decoded, ':');
    if ($lastColon === false) return null;
    $payload = substr($decoded, 0, $lastColon);
    $sig     = substr($decoded, $lastColon + 1);
    if (!hash_equals(hash_hmac('sha256', $payload, FILE_TOKEN_SECRET), $sig)) return null;
    $parts = explode(':', $payload);
    if (count($parts) !== 2) return null;
    if (time() > (int)$parts[1]) return null;
    return (int)$parts[0];
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash(string $key, string $message = ''): string {
    startSession();
    if ($message !== '') {
        $_SESSION['flash'][$key] = $message;
        return '';
    }
    $msg = $_SESSION['flash'][$key] ?? '';
    unset($_SESSION['flash'][$key]);
    return $msg;
}
