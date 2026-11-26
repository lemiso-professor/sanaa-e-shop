<?php
/** Delivery choices: standard (marketplace rate), courier companies and approved riders. */

const RIDER_VEHICLES = ['motorbike' => 'Motorbike', 'bicycle' => 'Bicycle', 'car' => 'Car', 'van' => 'Van / pickup', 'on_foot' => 'On foot'];
const RIDER_RECOMMEND_AFTER = 5;   // completed deliveries after which a rider is recommended automatically

/** Courier companies (DHL, G4S, Wells Fargo...). Admin manages these. */
function courier_options(bool $onlyActive = true): array
{
    return rows('SELECT * FROM delivery_options' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, name');
}

function rider_delivered_count(int $riderId): int
{
    return (int)val("SELECT COUNT(*) FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE o.rider_id = ? AND so.status = 'delivered'", [$riderId]);
}

function rider_is_recommended(array $r): bool
{
    return !empty($r['is_recommended']) || (int)($r['delivered'] ?? 0) >= RIDER_RECOMMEND_AFTER;
}

/** Approved riders customers can choose, recommended and most experienced first. */
function riders_for_checkout(?int $exceptUserId = null): array
{
    $list = rows("SELECT r.*, u.full_name,
                    (SELECT COUNT(*) FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE o.rider_id = r.id AND so.status = 'delivered') AS delivered
                  FROM riders r JOIN users u ON u.id = r.user_id
                  WHERE r.status = 'active' AND r.is_available = 1 AND u.status = 'active' AND r.user_id <> ?", [(int)$exceptUserId]);
    foreach ($list as &$r) $r['recommended'] = rider_is_recommended($r);
    unset($r);
    usort($list, fn($a, $b) => [$b['recommended'], (int)$b['delivered'], (float)$a['fee']] <=> [$a['recommended'], (int)$a['delivered'], (float)$b['fee']]);
    return $list;
}

/**
 * Validate the delivery choice posted at checkout ("std", "opt-ID" or "rider-ID").
 * Returns ['label' => string, 'fee' => ?float (per seller parcel; null = standard marketplace rate),
 *          'option_id' => ?int, 'rider_id' => ?int, 'error' => ?string].
 */
function resolve_delivery(string $choice, string $county): array
{
    $ok = fn($label, $fee, $opt = null, $rider = null) => ['label' => $label, 'fee' => $fee, 'option_id' => $opt, 'rider_id' => $rider, 'error' => null];
    $bad = fn($m) => ['label' => '', 'fee' => null, 'option_id' => null, 'rider_id' => null, 'error' => $m];
    if ($choice === '' || $choice === 'std') return $ok('Standard delivery', null);
    if (preg_match('/^opt-(\d{1,9})$/', $choice, $m)) {
        $o = row('SELECT * FROM delivery_options WHERE id = ? AND is_active = 1', [(int)$m[1]]);
        return $o ? $ok($o['name'], (float)$o['fee'], (int)$o['id']) : $bad('That delivery company is not available. Please choose another option.');
    }
    if (preg_match('/^rider-(\d{1,9})$/', $choice, $m)) {
        $r = row("SELECT r.*, u.full_name FROM riders r JOIN users u ON u.id = r.user_id WHERE r.id = ? AND r.status = 'active' AND r.is_available = 1 AND u.status = 'active'", [(int)$m[1]]);
        if (!$r || (int)$r['user_id'] === (int)(current_user()['id'] ?? 0)) return $bad('That rider is not available right now. Please choose another option.');
        if ($r['county'] !== $county) return $bad($r['full_name'] . ' delivers in ' . $r['county'] . '. Please choose a rider in your county or another option.');
        return $ok('Rider: ' . $r['full_name'], (float)$r['fee'], null, (int)$r['id']);
    }
    return $bad('Please choose a delivery option.');
}

/** The current user's rider record (any account can be a rider once approved), or null. */
function current_rider(): ?array
{
    $u = current_user();
    return $u ? row('SELECT * FROM riders WHERE user_id = ?', [$u['id']]) : null;
}

/** Rider pages: must be an approved, active rider. Returns [user, rider]. */
function require_rider(): array
{
    $u = require_login();
    if ($u['role'] === 'admin') abort(403, 'Rider pages are for rider accounts.');
    $r = row('SELECT * FROM riders WHERE user_id = ?', [$u['id']]);
    if (!$r) { flash('info', 'Apply to become a rider first.'); redirect('become-rider.php'); }
    if ($r['status'] === 'suspended') abort(403, 'Your rider account is suspended. Please contact Sana E-Shop support.');
    return [$u, $r];
}

/** HTML (already escaped) describing how an order is delivered, with the rider's phone when one was chosen. */
function order_delivery_html(int $orderId): string
{
    $o = row('SELECT o.delivery_label, o.rider_id, r.phone AS rider_phone, r.vehicle_type FROM orders o LEFT JOIN riders r ON r.id = o.rider_id WHERE o.id = ?', [$orderId]);
    if (!$o) return '';
    $h = e($o['delivery_label'] ?: 'Standard delivery');
    if ($o['rider_id'] && $o['rider_phone']) $h .= '<br><small class="text-muted">' . e(RIDER_VEHICLES[$o['vehicle_type']] ?? '') . ' &middot; <a href="tel:' . e($o['rider_phone']) . '">' . e($o['rider_phone']) . '</a></small>';
    return $h;
}
