<?php
declare(strict_types=1);

function e(mixed $value): string
{
    // Escape output before printing it into HTML.
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    // Keep redirects relative to the project folder.
    header('Location: ' . APP_BASE . $path);
    exit;
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    // Flash messages survive one redirect, then they are removed.
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function status_class(string $status): string
{
    // Converts a database status into a CSS class name.
    return match ($status) {
        'Available' => 'status-available',
        'Low Stock' => 'status-low',
        default => 'status-out',
    };
}

function relative_time(?string $datetime): string
{
    if (!$datetime) {
        return 'Never';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return 'Never';
    }
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    }
    return date('d M Y', $timestamp);
}

function short_text(string $text, int $limit = 90): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($text, 0, $limit, '...');
    }
    return strlen($text) > $limit ? substr($text, 0, $limit - 3) . '...' : $text;
}

function overall_status(int $available, int $low, int $out): string
{
    if ($available > 0) {
        return 'Available';
    }
    if ($low > 0) {
        return 'Low Stock';
    }
    return $out > 0 ? 'Out of Stock' : 'Out of Stock';
}

function active_label(int|string|null $active): string
{
    return ((int) $active === 1) ? 'Active' : 'Inactive';
}

function request_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function fuel_status_options(): array
{
    return ['Available', 'Low Stock', 'Out of Stock'];
}
