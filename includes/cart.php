<?php
/** Cart: stored in the database for logged-in customers, in the session for guests. */

function cart_uses_db(): ?array
{
    $u = current_user();
    return ($u && $u['role'] === 'customer') ? $u : null;
}
function cart_id(int $userId): int
{
    $cid = val('SELECT id FROM carts WHERE user_id = ?', [$userId]);
    if (!$cid) { q('INSERT INTO carts (user_id) VALUES (?)', [$userId]); $cid = db()->lastInsertId(); }
    return (int)$cid;
}
function cart_map(): array
{
    if ($u = cart_uses_db()) {
        $m = [];
        foreach (rows('SELECT ci.product_id, ci.quantity FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?', [$u['id']]) as $r) $m[(int)$r['product_id']] = (int)$r['quantity'];
        return $m;
    }
    return $_SESSION['cart'] ?? [];
}
function cart_set(int $pid, int $qty): void
{
    if ($u = cart_uses_db()) {
        $cid = cart_id((int)$u['id']);
        if ($qty <= 0) q('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cid, $pid]);
        else q('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)', [$cid, $pid, $qty]);
    } else {
        if ($qty <= 0) unset($_SESSION['cart'][$pid]); else $_SESSION['cart'][$pid] = $qty;
    }
}
function cart_clear(): void
{
    if ($u = cart_uses_db()) q('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?', [$u['id']]);
    unset($_SESSION['cart']);
}
function cart_merge_session(int $userId): void
{
    $role = val('SELECT role FROM users WHERE id = ?', [$userId]);
    if ($role !== 'customer' || empty($_SESSION['cart'])) return;
    $guest = $_SESSION['cart']; unset($_SESSION['cart']);
    $cid = cart_id($userId);
    foreach ($guest as $pid => $qty) {
        if (!val('SELECT id FROM products WHERE id = ?', [(int)$pid])) continue;
        q('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)', [$cid, (int)$pid, (int)$qty]);
    }
}
function cart_count(): int { return (int)array_sum(cart_map()); }

/** Cart lines with product details. */
function cart_lines(): array
{
    $map = cart_map();
    if (!$map) return [];
    $ids = array_keys($map);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $lines = [];
    foreach (rows("SELECT " . PRODUCT_COLS . ", s.status AS shop_status " . PRODUCT_FROM . " WHERE p.id IN ($in) ORDER BY p.id", $ids) as $p) {
        $p['quantity'] = min($map[$p['id']], max(1, (int)$p['stock']));
        $p['purchasable'] = $p['status'] === 'approved' && $p['is_available'] && $p['shop_status'] === 'active' && $p['stock'] > 0;
        $p['line_total'] = $p['price'] * $p['quantity'];
        $lines[] = $p;
    }
    return $lines;
}
function shipping_for_subtotal(float $sub): float
{
    $fee = (float)setting('shipping_fee', '300');
    $free = (float)setting('free_shipping_threshold', '0');
    return ($free > 0 && $sub >= $free) ? 0.0 : $fee;
}
/** ['lines','by_shop'=>[shop_id=>[name,sub,ship]],'subtotal','shipping','total'] */
function cart_summary(): array
{
    $lines = cart_lines(); $by = []; $sub = 0;
    foreach ($lines as $l) {
        if (!$l['purchasable']) continue;
        $sid = $l['shop_id'];
        $by[$sid]['name'] = $l['shop_name'];
        $by[$sid]['sub'] = ($by[$sid]['sub'] ?? 0) + $l['line_total'];
        $sub += $l['line_total'];
    }
    $ship = 0;
    foreach ($by as $k => $s) { $by[$k]['ship'] = shipping_for_subtotal($s['sub']); $ship += $by[$k]['ship']; }
    return ['lines' => $lines, 'by_shop' => $by, 'subtotal' => $sub, 'shipping' => $ship, 'total' => $sub + $ship];
}
