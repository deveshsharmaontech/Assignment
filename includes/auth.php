<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/config.php';

/** Attempt admin login. Returns true on success. */
function admin_login(string $username, string $password): bool {
    bootstrap_session();
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, username, password_hash, is_active FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || (int)$user['is_active'] !== 1) {
        return false;
    }
    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }
    regenerate_session();
    $_SESSION['admin_user'] = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'login_time' => time(),
    ];
    return true;
}

/** Log out current admin. */
function admin_logout(): void {
    bootstrap_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'] ?? '/', $params['domain'] ?? '', (bool)($params['secure'] ?? false), true);
    }
    session_destroy();
}

/** Check if admin is logged in; redirect to login if not when $redirect = true. */
function require_admin_login(bool $redirect = true): bool {
    bootstrap_session();
    if (!empty($_SESSION['admin_user']['id'])) {
        return true;
    }
    if ($redirect) {
        header('Location: ' . APP_BASE_URL . '/admin/login.php');
        exit;
    }
    return false;
}

?>

