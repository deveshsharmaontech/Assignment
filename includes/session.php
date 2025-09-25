<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Initialize secure session settings and start session if not active.
 */
function bootstrap_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookieParams['path'] ?? '/',
        'domain' => $cookieParams['domain'] ?? '',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name(SESSION_NAME);
    session_start();
}

/** Regenerate session ID to prevent fixation. */
function regenerate_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        bootstrap_session();
    }
    session_regenerate_id(true);
}

?>

