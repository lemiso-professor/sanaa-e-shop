<?php
/** Loaded by every page: config, DB, session, helpers, CSRF check on all POSTs. */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('sana_session');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:sans-serif;padding:40px">';
    echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    if (APP_DEBUG) echo '<pre>' . htmlspecialchars((string)$e) . '</pre>';
    echo '</body>';
    exit;
});

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/delivery.php';
require_once __DIR__ . '/components.php';

// Every POST request in the application must carry a valid CSRF token.
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
