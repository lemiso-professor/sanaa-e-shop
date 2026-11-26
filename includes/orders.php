<?php
/** Order placement and status workflow (multi-vendor). */

const SELLER_FLOW = [
    'pending'    => ['accepted', 'rejected'],
    'accepted'   => ['processing'],
    'processing' => ['ready'],
    'ready'      => ['dispatched'],
    'dispatched' => ['delivered'],
];
const SO_STATUSES = ['pending', 'accepted', 'rejected', 'processing', 'ready', 'dispatched', 'delivered', 'cancelled'];

/**
 * Create one customer order + one sub-order per seller, re-checking and reducing stock
 * inside a single transaction. Returns [orderId|null, errorMessage|null].
 */
function place_order(array $user, array $d): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $map = cart_map();
        if (!$map) throw new RuntimeException('Your cart is empty.');
        $ids = array_keys($map);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $prods = rows("SELECT p.*, s.status AS shop_status, s.user_id AS seller_user, s.name AS shop_name
                       FROM products p JOIN seller_shops s ON s.id = p.shop_id WHERE p.id IN ($in) FOR UPDATE", $ids);
        if (count($prods) !== count($ids)) throw new RuntimeException('Some items in your cart are no longer available. Please review your cart.');

        $byShop = []; $subtotal = 0;
        foreach ($prods as $p) {
            $qty = (int)$map[$p['id']];
            if ($p['status'] !== 'approved' || !$p['is_available'] || $p['shop_status'] !== 'active')
                throw new RuntimeException('"' . $p['name'] . '" is no longer available.');
            if ($qty < 1 || $p['stock'] < $qty)
                throw new RuntimeException('Only ' . (int)$p['stock'] . ' left of "' . $p['name'] . '". Please update your cart.');
            $byShop[$p['shop_id']]['seller_user'] = $p['seller_user'];
            $byShop[$p['shop_id']]['items'][] = ['p' => $p, 'qty' => $qty];
            $byShop[$p['shop_id']]['sub'] = ($byShop[$p['shop_id']]['sub'] ?? 0) + $p['price'] * $qty;
            $subtotal += $p['price'] * $qty;
        }
        // Delivery: standard marketplace rate, a courier company or a chosen rider (fixed fee per seller parcel).
        $dv = resolve_delivery((string)($d['delivery'] ?? 'std'), (string)$d['county']);
        if ($dv['error']) throw new RuntimeException($dv['error']);
        $shipping = 0;
        foreach ($byShop as $sid => $s) {
            $byShop[$sid]['ship'] = $dv['fee'] === null ? shipping_for_subtotal($s['sub']) : (float)$dv['fee'];
            $shipping += $byShop[$sid]['ship'];
        }
        $total = $subtotal + $shipping;
        $number = 'SE' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));

        q('INSERT INTO orders (order_number, user_id, customer_name, phone, email, county, town, address, notes, payment_method, subtotal, shipping_total, total, delivery_label, delivery_option_id, rider_id)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
          [$number, $user['id'], $d['name'], $d['phone'], $d['email'], $d['county'], $d['town'], $d['address'], $d['notes'], $d['payment_method'], $subtotal, $shipping, $total,
           $dv['label'], $dv['option_id'], $dv['rider_id']]);
        $orderId = (int)$pdo->lastInsertId();

        foreach ($byShop as $sid => $s) {
            q('INSERT INTO seller_orders (order_id, shop_id, subtotal, shipping_fee, total) VALUES (?,?,?,?,?)',
              [$orderId, $sid, $s['sub'], $s['ship'], $s['sub'] + $s['ship']]);
            $soId = (int)$pdo->lastInsertId();
            // The seller sees the chosen courier/rider straight away (it is pre-filled as the dispatch courier).
            if ($dv['fee'] !== null) q('INSERT INTO shipping_details (seller_order_id, courier) VALUES (?,?)', [$soId, $dv['label']]);
            foreach ($s['items'] as $it) {
                $p = $it['p'];
                $upd = q('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$it['qty'], $p['id'], $it['qty']]);
                if ($upd->rowCount() !== 1) throw new RuntimeException('"' . $p['name'] . '" just sold out. Please update your cart.');
                q('INSERT INTO order_items (order_id, seller_order_id, product_id, product_name, price, quantity, line_total) VALUES (?,?,?,?,?,?,?)',
                  [$orderId, $soId, $p['id'], $p['name'], $p['price'], $it['qty'], $p['price'] * $it['qty']]);
            }
        }
        q('INSERT INTO payments (order_id, method, amount, status) VALUES (?,?,?,?)', [$orderId, $d['payment_method'], $total, 'pending']);
        $pdo->commit();
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return [null, $e->getMessage()];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    cart_clear();
    foreach ($byShop as $s) notify((int)$s['seller_user'], 'New order received', "Order $number has items from your shop." . ($dv['fee'] !== null ? ' Delivery: ' . $dv['label'] . '.' : ''), 'seller/orders.php');
    if ($dv['rider_id']) notify((int)val('SELECT user_id FROM riders WHERE id = ?', [$dv['rider_id']]), 'New delivery job', "Order $number was assigned to you for delivery in {$d['town']}.", 'rider/index.php');
    notify_admins('New order placed', "Order $number - " . money($total), 'admin/order.php?id=' . $orderId);
    notify((int)$user['id'], 'Order placed', "Your order $number was received. Sellers will confirm it shortly.", 'customer/order.php?id=' . $orderId);
    return [$orderId, null];
}

/** Put stock back for all items of a seller order. */
function restore_stock(int $soId): void
{
    foreach (rows('SELECT product_id, quantity FROM order_items WHERE seller_order_id = ?', [$soId]) as $i) {
        if ($i['product_id']) q('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
    }
}

/**
 * Change a seller order's status. $force = admin override (any non-final state -> any status).
 * Returns error string or null on success.
 */
function set_seller_order_status(int $soId, string $new, array $extra = [], bool $force = false): ?string
{
    $so = row('SELECT so.*, o.order_number, o.user_id AS customer_id, s.user_id AS seller_user
               FROM seller_orders so JOIN orders o ON o.id = so.order_id JOIN seller_shops s ON s.id = so.shop_id WHERE so.id = ?', [$soId]);
    if (!$so) return 'Order not found.';
    $old = $so['status'];
    if (!in_array($new, SO_STATUSES, true)) return 'Invalid status.';
    if (in_array($old, ['rejected', 'cancelled', 'delivered'], true)) return 'This order is already closed and cannot be changed.';
    if (!$force && !in_array($new, SELLER_FLOW[$old] ?? [], true)) return 'That status change is not allowed.';
    if ($new === 'rejected' && trim($extra['reason'] ?? '') === '') return 'Please give a reason for rejecting the order.';
    if ($new === 'dispatched') {
        $ship = row('SELECT courier FROM shipping_details WHERE seller_order_id = ?', [$soId]);
        if (empty($ship['courier']) && trim($extra['courier'] ?? '') === '') return 'Please enter the courier or delivery method before dispatching.';
    }

    $pdo = db(); $pdo->beginTransaction();
    try {
        q('UPDATE seller_orders SET status = ?, rejection_reason = ? WHERE id = ?',
          [$new, in_array($new, ['rejected', 'cancelled'], true) ? ($extra['reason'] ?? null) : $so['rejection_reason'], $soId]);
        if (in_array($new, ['rejected', 'cancelled'], true)) restore_stock($soId);
        if ($new === 'dispatched') save_shipping($soId, $extra);
        if ($new === 'dispatched') q('UPDATE shipping_details SET dispatched_at = NOW() WHERE seller_order_id = ?', [$soId]);
        if ($new === 'delivered') {
            q('INSERT INTO shipping_details (seller_order_id, delivered_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE delivered_at = NOW()', [$soId]);
        }
        recompute_order_status((int)$so['order_id']);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }

    $msg = ['accepted' => 'was accepted by the seller', 'rejected' => 'was rejected by the seller' . (!empty($extra['reason']) ? ': ' . $extra['reason'] : ''),
            'processing' => 'is being prepared', 'ready' => 'is ready for dispatch', 'dispatched' => 'has been dispatched',
            'delivered' => 'was delivered', 'cancelled' => 'was cancelled'][$new] ?? "is now $new";
    notify((int)$so['customer_id'], 'Order update', "Part of order {$so['order_number']} $msg.", 'customer/order.php?id=' . $so['order_id']);
    return null;
}

function save_shipping(int $soId, array $x): void
{
    q('INSERT INTO shipping_details (seller_order_id, courier, tracking_number, tracking_url, notes) VALUES (?,?,?,?,?)
       ON DUPLICATE KEY UPDATE courier = COALESCE(NULLIF(VALUES(courier), ""), courier), tracking_number = VALUES(tracking_number),
       tracking_url = VALUES(tracking_url), notes = VALUES(notes)',
      [$soId, trim($x['courier'] ?? ''), trim($x['tracking_number'] ?? ''), trim($x['tracking_url'] ?? ''), trim($x['notes'] ?? '')]);
}

/** Derive the parent order status from its seller orders. */
function recompute_order_status(int $orderId): void
{
    $st = array_column(rows('SELECT status FROM seller_orders WHERE order_id = ?', [$orderId]), 'status');
    $live = array_values(array_filter($st, fn($s) => !in_array($s, ['rejected', 'cancelled'], true)));
    if (!$st) return;
    if (!$live) $status = 'cancelled';
    elseif (count(array_unique($live)) === 1 && $live[0] === 'delivered') $status = 'delivered';
    elseif (array_intersect($live, ['dispatched', 'delivered'])) $status = 'shipped';
    elseif (array_intersect($live, ['accepted', 'processing', 'ready'])) $status = 'processing';
    else $status = 'pending';
    q('UPDATE orders SET status = ? WHERE id = ?', [$status, $orderId]);
    if ($status === 'cancelled') {
        q("UPDATE payments SET status = 'cancelled' WHERE order_id = ? AND status = 'pending'", [$orderId]);
    } else {
        // Rejected/cancelled seller orders are no longer payable: the amount due follows the live sub-orders.
        $t = row("SELECT COALESCE(SUM(subtotal),0) s, COALESCE(SUM(shipping_fee),0) f FROM seller_orders WHERE order_id = ? AND status NOT IN ('rejected','cancelled')", [$orderId]);
        q('UPDATE orders SET subtotal = ?, shipping_total = ?, total = ? WHERE id = ?', [$t['s'], $t['f'], $t['s'] + $t['f'], $orderId]);
        $pending = rows("SELECT id FROM payments WHERE order_id = ? AND status = 'pending'", [$orderId]);
        if (count($pending) === 1) {
            $due = max(0, $t['s'] + $t['f'] - (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ? AND status = 'confirmed'", [$orderId]));
            if ($due <= 0) q('DELETE FROM payments WHERE id = ?', [$pending[0]['id']]);
            else q('UPDATE payments SET amount = ? WHERE id = ?', [$due, $pending[0]['id']]);
        }
    }
    sync_payment_status($orderId);
}

/** orders.payment_status mirrors the payment records. */
function sync_payment_status(int $orderId): void
{
    $o = row('SELECT total, status FROM orders WHERE id = ?', [$orderId]);
    $paid = (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ? AND status = 'confirmed'", [$orderId]);
    if ($paid >= (float)$o['total'] - 0.001) $ps = 'confirmed';
    elseif ($o['status'] === 'cancelled') $ps = 'cancelled';
    elseif (val("SELECT COUNT(*) FROM payments WHERE order_id = ? AND status = 'pending'", [$orderId])) $ps = 'pending';
    elseif (val("SELECT COUNT(*) FROM payments WHERE order_id = ? AND status = 'failed'", [$orderId])) $ps = 'failed';
    else $ps = 'pending';
    q('UPDATE orders SET payment_status = ? WHERE id = ?', [$ps, $orderId]);
}

/** Customer may cancel while no seller has accepted anything yet. */
function customer_can_cancel(int $orderId): bool
{
    return !val("SELECT COUNT(*) FROM seller_orders WHERE order_id = ? AND status NOT IN ('pending','rejected','cancelled')", [$orderId])
        && (bool)val("SELECT COUNT(*) FROM seller_orders WHERE order_id = ? AND status = 'pending'", [$orderId]);
}

function has_purchased(int $userId, int $productId): bool
{
    return (bool)val("SELECT COUNT(*) FROM order_items oi JOIN seller_orders so ON so.id = oi.seller_order_id JOIN orders o ON o.id = oi.order_id
                      WHERE o.user_id = ? AND oi.product_id = ? AND so.status = 'delivered'", [$userId, $productId]);
}

/** Admin: record a manual payment (e.g. M-Pesa). Returns error string or null. */
function record_payment(int $orderId, string $method, float $amount, string $reference, string $status, string $notes, int $adminId): ?string
{
    $o = row('SELECT id, order_number, user_id, total FROM orders WHERE id = ?', [$orderId]);
    if (!$o) return 'Order not found.';
    if (!in_array($method, ['cod', 'mpesa'], true)) return 'Invalid payment method.';
    if (!in_array($status, ['pending', 'confirmed', 'failed', 'cancelled'], true)) return 'Invalid payment status.';
    if ($amount <= 0 || $amount > 10000000) return 'Enter a valid amount.';
    $reference = strtoupper(trim($reference));
    if ($method === 'mpesa' && $status === 'confirmed' && !preg_match('/^[A-Z0-9]{8,12}$/', $reference)) return 'Enter the M-Pesa transaction code (8–12 letters/numbers).';
    if ($reference !== '' && val('SELECT id FROM payments WHERE reference = ?', [$reference])) return 'That reference has already been recorded.';
    q('INSERT INTO payments (order_id, method, amount, reference, status, notes, recorded_by) VALUES (?,?,?,?,?,?,?)',
      [$orderId, $method, $amount, $reference ?: null, $status, mb_substr($notes, 0, 255) ?: null, $adminId]);
    sync_payment_status($orderId);
    if ($status === 'confirmed') notify((int)$o['user_id'], 'Payment confirmed', 'We recorded your payment of ' . money($amount) . ' for order ' . $o['order_number'] . '.', 'customer/order.php?id=' . $orderId);
    return null;
}

/** Admin: change the status of an existing payment record. */
function set_payment_status(int $paymentId, string $status, int $adminId): ?string
{
    $p = row('SELECT p.*, o.order_number, o.user_id FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.id = ?', [$paymentId]);
    if (!$p) return 'Payment not found.';
    if (!in_array($status, ['pending', 'confirmed', 'failed', 'cancelled'], true)) return 'Invalid status.';
    q('UPDATE payments SET status = ?, recorded_by = ? WHERE id = ?', [$status, $adminId, $paymentId]);
    sync_payment_status((int)$p['order_id']);
    if ($status === 'confirmed') notify((int)$p['user_id'], 'Payment confirmed', 'Payment for order ' . $p['order_number'] . ' was confirmed.', 'customer/order.php?id=' . $p['order_id']);
    return null;
}
