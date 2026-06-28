<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function log_login_attempt(?int $user_id, string $email, string $outcome, string $ip): void
{
    $stmt = db()->prepare('INSERT INTO login_logs (user_id, email_attempted, outcome, ip_address) VALUES (?, ?, ?, ?)');
    $stmt->execute([$user_id, $email, $outcome, $ip]);
}

function log_audit(int $actor_id, string $action, string $table, int $target_id, ?string $details = null): void
{
    $stmt = db()->prepare('INSERT INTO audit_logs (user_id, action, target_table, target_id, details) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$actor_id, $action, $table, $target_id, $details]);
}
