<?php
function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}
function money(float $val): string {
    return number_format($val, 0, '.', ',');
}
function setting(string $key, $default = null): ?string {
    return Database::setting($key, $default);
}
function asset(string $path): string {
    return '/assets/' . ltrim($path, '/');
}
function url(string $path = ''): string {
    return '/' . ltrim($path, '/');
}
function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    if ($diff->h > 0)  return $diff->h . ' ساعة';
    if ($diff->i > 0)  return $diff->i . ' دقيقة';
    return 'الآن';
}
function csrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="_csrf" value="' . $_SESSION['csrf_token'] . '">';
}
