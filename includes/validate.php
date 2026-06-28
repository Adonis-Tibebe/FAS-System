<?php
declare(strict_types=1);

function is_valid_email(string $email): bool
{
    // PHP already has a reliable email checker.
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_valid_phone(string $phone): bool
{
    // Ethiopian mobile format, while still allowing the field to be optional.
    return $phone === '' || preg_match('/^(\+251|0)9\d{8}$/', $phone) === 1;
}

function is_valid_password(string $password): bool
{
    return strlen($password) >= 8;
}

function required(array &$errors, string $key, string $value, string $label): void
{
    // Reusable required-field check for server-side validation.
    if (trim($value) === '') {
        $errors[$key] = $label . ' is required.';
    }
}

function validate_report_description(string $description): ?string
{
    $length = strlen(trim($description));
    if ($length < 10) {
        return 'Description must be at least 10 characters.';
    }
    if ($length > 500) {
        return 'Description must be 500 characters or fewer.';
    }
    return null;
}
