<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_post()) redirect('cart.php');

$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch' || ($_POST['ajax'] ?? '') === '1';
$back = safe_next(post('back'), 'cart.php');
function respond(bool $ok, string $msg, string $back, bool $ajax): never
{
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => $ok, 'message' => $msg, 'cart_count' => cart_count()]);
        exit;
    }
    flash($ok ? 'success' : 'error', $msg);
    redirect($back);
}

$u = current_user();
if ($u && $u['role'] !== 'customer') respond(false, 'Please use a customer account to shop.', $back, $ajax);

$action = post('action'); $pid = (int)post('product_id');
$p = row('SELECT p.id, p.name, p.stock, p.status, p.is_available, s.status AS shop_status FROM products p JOIN seller_shops s ON s.id = p.shop_id WHERE p.id = ?', [$pid]);
$map = cart_map();

if ($action === 'add') {
    $qty = max(1, (int)post('quantity', '1'));
    if (!$p || $p['status'] !== 'approved' || !$p['is_available'] || $p['shop_status'] !== 'active' || $p['stock'] < 1)
        respond(false, 'Sorry, this product is not available.', $back, $ajax);
    $new = ($map[$pid] ?? 0) + $qty;
    $capped = $new > $p['stock'];
    cart_set($pid, min($new, (int)$p['stock']));
    if (post('buy_now') === '1' && !$ajax) redirect($u ? 'checkout.php' : 'cart.php');
    respond(true, $capped ? 'Added the maximum available (' . $p['stock'] . ') of ' . $p['name'] . '.' : '“' . $p['name'] . '” added to your cart.', $back, $ajax);
}
if ($action === 'update') {
    $qty = (int)post('quantity');
    if ($qty <= 0) { cart_set($pid, 0); respond(true, 'Item removed.', 'cart.php', $ajax); }
    if (!$p) { cart_set($pid, 0); respond(false, 'Product no longer exists.', 'cart.php', $ajax); }
    cart_set($pid, min($qty, max(1, (int)$p['stock'])));
    respond(true, $qty > $p['stock'] ? 'Only ' . $p['stock'] . ' available.' : 'Cart updated.', 'cart.php', $ajax);
}
if ($action === 'remove') { cart_set($pid, 0); respond(true, 'Item removed from your cart.', 'cart.php', $ajax); }
if ($action === 'clear') { cart_clear(); respond(true, 'Cart cleared.', 'cart.php', $ajax); }
respond(false, 'Invalid request.', 'cart.php', $ajax);
