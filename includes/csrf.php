<?php
declare(strict_types=1);

function csrf_token(): string
{
    // Token is created once per session and reused by forms.
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    // Stop the request if the hidden form token is missing or changed.
    $sent = $_POST['csrf_token'] ?? '';
    $real = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || !is_string($real) || !hash_equals($real, $sent)) {
        http_response_code(400);
        exit('Invalid form token. Please go back and try again.');
    }
}
