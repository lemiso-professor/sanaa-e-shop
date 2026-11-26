<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_post()) redirect('index.php');
$ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch' || ($_POST['ajax'] ?? '') === '1';
$back = safe_next(post('back'), 'customer/wishlist.php');
$u = current_user();

function wl_respond(array $data, string $back, bool $ajax): never
{
    if ($ajax) { header('Content-Type: application/json'); echo json_encode($data); exit; }
    flash(!empty($data['ok']) ? 'success' : 'error', $data['message']);
    redirect($back);
}
if (!$u) wl_respond(['ok' => false, 'message' => 'Please log in to use your wishlist.', 'login' => url('login.php?next=' . urlencode(url($back)))], 'login.php', $ajax);
if ($u['role'] !== 'customer') wl_respond(['ok' => false, 'message' => 'Wishlists are for customer accounts.'], $back, $ajax);

$pid = (int)post('product_id');
if (!val('SELECT id FROM products WHERE id = ?', [$pid])) wl_respond(['ok' => false, 'message' => 'Product not found.'], $back, $ajax);
if (val('SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?', [$u['id'], $pid])) {
    q('DELETE FROM wishlists WHERE user_id = ? AND product_id = ?', [$u['id'], $pid]);
    wl_respond(['ok' => true, 'active' => false, 'message' => 'Removed from your wishlist.'], $back, $ajax);
}
q('INSERT INTO wishlists (user_id, product_id) VALUES (?,?)', [$u['id'], $pid]);
wl_respond(['ok' => true, 'active' => true, 'message' => 'Saved to your wishlist.'], $back, $ajax);
