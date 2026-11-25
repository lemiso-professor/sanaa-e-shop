<?php
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = row('SELECT id, role, status, full_name, email, phone FROM users WHERE id = ?', [$_SESSION['user_id']]);
            if (!$user || $user['status'] === 'suspended') {
                $suspended = $user && $user['status'] === 'suspended';
                $user = null; unset($_SESSION['user_id'], $_SESSION['role']);
                if ($suspended) flash('error', 'Your account has been suspended. Please contact support.');
            }
        }
    }
    return $user;
}
function is_logged_in(): bool { return current_user() !== null; }

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['role'] = $u['role'];
    q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
    cart_merge_session((int)$u['id']);
}
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
function home_for(array $u): string
{
    return ['admin' => 'admin/index.php', 'seller' => 'seller/index.php', 'customer' => 'customer/index.php'][$u['role']] ?? 'index.php';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $u;
}
function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) abort(403, 'You do not have permission to view this page.');
    return $u;
}
function require_customer(): array { return require_role('customer'); }
function require_admin(): array { return require_role('admin'); }
/** Seller pages: must be an approved, active seller. Returns [user, shop]. */
function require_seller(): array
{
    $u = require_role('seller');
    if ($u['status'] !== 'active') redirect('seller/status.php');
    $shop = row('SELECT * FROM seller_shops WHERE user_id = ?', [$u['id']]);
    if (!$shop) redirect('seller/status.php');
    if ($shop['status'] === 'suspended') abort(403, 'Your shop is suspended. Please contact Sana E-Shop support.');
    return [$u, $shop];
}
