<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/audit.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Sessions keep track of the logged-in user and their role.
    session_start();
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function is_logged_in(): bool
{
    return current_user_id() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('Please log in first.', 'danger');
        redirect('/staff/login.php');
    }

    // Users are logged out after a configurable period of inactivity.
    $timeout = (int) setting('session_timeout_minutes', '30') * 60;
    if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > $timeout) {
        logout_user();
        session_start();
        flash('Your session expired. Please log in again.', 'danger');
        redirect('/staff/login.php');
    }
    $_SESSION['last_activity'] = time();
}

function require_role(string ...$allowed): void
{
    // First make sure the user is logged in, then check their role.
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $allowed, true)) {
        http_response_code(403);
        include __DIR__ . '/../403.php';
        exit;
    }
}

function require_own_station(int $requested_station_id): void
{
    if (($_SESSION['role'] ?? '') === 'admin') {
        return;
    }
    if ((int) ($_SESSION['station_id'] ?? 0) !== $requested_station_id) {
        http_response_code(403);
        include __DIR__ . '/../403.php';
        exit;
    }
}

function login_user(string $email, string $password, array $allowed_roles): bool
{
    // Dummy hash keeps the timing similar even if the email does not exist.
    $dummy_hash = '$2y$10$6nnQFTZAvsPq6Ew3RoMxSuUSF8a20/6YaLmVMKbJZ9QZviMJz92Yi';
    $stmt = db()->prepare('SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id WHERE u.email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    $hash = $user['password_hash'] ?? $dummy_hash;
    $password_ok = password_verify($password, $hash);
    $ip = request_ip();

    if (!$user) {
        log_login_attempt(null, $email, 'failure', $ip);
        return false;
    }

    if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        log_login_attempt((int) $user['user_id'], $email, 'locked', $ip);
        return false;
    }

    $allowed = in_array($user['role_name'], $allowed_roles, true);
    $active = (int) $user['is_active'] === 1;
    if (!$password_ok || !$allowed || !$active) {
        // Failed attempts can temporarily lock the account.
        $failed = (int) $user['failed_attempts'] + 1;
        $threshold = (int) setting('lockout_threshold', '5');
        $locked_until = null;
        if ($failed >= $threshold) {
            $locked_until = date('Y-m-d H:i:s', time() + ((int) setting('lockout_minutes', '15') * 60));
        }
        $update = db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE user_id = ?');
        $update->execute([$failed, $locked_until, (int) $user['user_id']]);
        log_login_attempt((int) $user['user_id'], $email, 'failure', $ip);
        return false;
    }

    // A fresh session ID helps prevent session fixation after login.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['user_id'];
    $_SESSION['role'] = $user['role_name'];
    $_SESSION['station_id'] = $user['station_id'] === null ? null : (int) $user['station_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['last_activity'] = time();
    db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?')->execute([(int) $user['user_id']]);
    log_login_attempt((int) $user['user_id'], $email, 'success', $ip);
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
