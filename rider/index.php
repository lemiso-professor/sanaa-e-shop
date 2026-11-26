<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$user, $rider] = require_rider();

if (is_post()) {
    $act = post('act');
    if ($act === 'availability') {
        q('UPDATE riders SET is_available = 1 - is_available WHERE id = ?', [$rider['id']]);
        flash('success', $rider['is_available'] ? 'You are now off duty. Customers will not see you at checkout.' : 'You are back on duty.');
    } elseif (in_array($act, ['pickup', 'deliver'], true)) {
        // Ownership check: the job must belong to an order assigned to THIS rider.
        $so = row('SELECT so.id, so.status FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE so.id = ? AND o.rider_id = ?', [(int)post('so_id'), $rider['id']]);
        if (!$so) { flash('error', 'That job is not assigned to you.'); }
        else {
            $err = null;
            if ($act === 'pickup') $err = $so['status'] === 'ready' ? set_seller_order_status((int)$so['id'], 'dispatched', ['courier' => 'Rider: ' . $user['full_name']]) : 'The seller has not marked this parcel ready yet.';
            else $err = $so['status'] === 'dispatched' ? set_seller_order_status((int)$so['id'], 'delivered') : 'Pick the parcel up first.';
            flash($err ? 'error' : 'success', $err ?: ($act === 'pickup' ? 'Marked as picked up. Safe riding!' : 'Delivery completed. Well done!'));
        }
    }
    redirect('rider/index.php');
}

$jobs = rows("SELECT so.id, so.status, so.shipping_fee, so.total, o.order_number, o.customer_name, o.phone, o.address, o.town, o.county, o.notes, o.payment_method, o.payment_status,
                s.name AS shop_name, s.location AS shop_location, s.phone AS shop_phone,
                (SELECT COALESCE(SUM(quantity),0) FROM order_items oi WHERE oi.seller_order_id = so.id) AS items, o.created_at
              FROM seller_orders so JOIN orders o ON o.id = so.order_id JOIN seller_shops s ON s.id = so.shop_id
              WHERE o.rider_id = ? AND so.status NOT IN ('rejected','cancelled') ORDER BY (so.status = 'delivered'), o.created_at DESC", [$rider['id']]);
$active = array_filter($jobs, fn($j) => $j['status'] !== 'delivered');
$done = array_filter($jobs, fn($j) => $j['status'] === 'delivered');
$earned = array_sum(array_map(fn($j) => (float)$j['shipping_fee'], $done));
$delivered = count($done);

$dash = 'rider'; $pageTitle = 'My deliveries';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions">
  <h1>My deliveries</h1>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="availability">
    <button class="btn <?= $rider['is_available'] ? 'btn-outline-danger' : 'btn-brand' ?>"><i class="fa-solid fa-power-off me-1"></i><?= $rider['is_available'] ? 'Go off duty' : 'Go on duty' ?></button></form>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="stat"><div class="stat__label">Status</div><div class="stat__value" style="font-size:1.2rem"><?= $rider['is_available'] ? '<span class="text-success">On duty</span>' : '<span class="text-muted">Off duty</span>' ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="stat__label">Active jobs</div><div class="stat__value"><?= count($active) ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="stat__label">Completed</div><div class="stat__value"><?= $delivered ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat"><div class="stat__label">Delivery fees earned</div><div class="stat__value"><?= money($earned) ?></div></div></div>
</div>
<?php if (rider_is_recommended(['is_recommended' => $rider['is_recommended'], 'delivered' => $delivered])): ?>
  <div class="alert alert-success"><i class="fa-solid fa-thumbs-up me-2"></i>You are a <strong>Recommended rider</strong>. Customers see this badge when choosing a rider.</div>
<?php else: ?>
  <div class="alert alert-info small"><i class="fa-solid fa-circle-info me-2"></i>Complete <?= max(0, RIDER_RECOMMEND_AFTER - $delivered) ?> more deliver<?= RIDER_RECOMMEND_AFTER - $delivered === 1 ? 'y' : 'ies' ?> to earn the <strong>Recommended</strong> badge automatically.</div>
<?php endif; ?>

<h3 class="mb-3">Active jobs</h3>
<?php if ($active): foreach ($active as $j): $cash = $j['payment_method'] === 'cod' && $j['payment_status'] !== 'confirmed'; ?>
  <div class="dash-card mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
      <div><span class="fw-semibold"><?= e($j['order_number']) ?></span> <span class="text-muted small">&middot; <?= (int)$j['items'] ?> item<?= (int)$j['items'] === 1 ? '' : 's' ?></span></div>
      <div><?= status_badge($j['status']) ?></div>
    </div>
    <div class="row g-3">
      <div class="col-md-6"><div class="small text-muted mb-1"><i class="fa-solid fa-store me-1"></i>Pick up from</div>
        <div class="fw-medium"><?= e($j['shop_name']) ?></div><div class="small"><?= e($j['shop_location'] ?: 'Location from the seller') ?><?php if ($j['shop_phone']): ?> &middot; <a href="tel:<?= e($j['shop_phone']) ?>"><?= e($j['shop_phone']) ?></a><?php endif; ?></div></div>
      <div class="col-md-6"><div class="small text-muted mb-1"><i class="fa-solid fa-location-dot me-1"></i>Deliver to</div>
        <div class="fw-medium"><?= e($j['customer_name']) ?> &middot; <a href="tel:<?= e($j['phone']) ?>"><?= e($j['phone']) ?></a></div><div class="small"><?= e($j['address']) ?>, <?= e($j['town']) ?>, <?= e($j['county']) ?></div>
        <?php if ($j['notes']): ?><div class="small text-muted">Note: <?= e($j['notes']) ?></div><?php endif; ?></div>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-3 border-top mt-3 pt-3">
      <span class="small">Your fee: <strong><?= money($j['shipping_fee']) ?></strong></span>
      <?php if ($cash): ?><span class="small text-danger"><i class="fa-solid fa-hand-holding-dollar me-1"></i>Collect cash: <strong><?= money($j['total']) ?></strong></span><?php endif; ?>
      <div class="ms-auto">
        <?php if ($j['status'] === 'ready'): ?>
          <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="act" value="pickup"><input type="hidden" name="so_id" value="<?= (int)$j['id'] ?>"><button class="btn btn-brand btn-sm"><i class="fa-solid fa-box me-1"></i>Picked up</button></form>
        <?php elseif ($j['status'] === 'dispatched'): ?>
          <form method="post" class="d-inline" data-confirm="Confirm that this parcel was handed to the customer?"><?= csrf_field() ?><input type="hidden" name="act" value="deliver"><input type="hidden" name="so_id" value="<?= (int)$j['id'] ?>"><button class="btn btn-brand btn-sm"><i class="fa-solid fa-circle-check me-1"></i>Mark delivered</button></form>
        <?php else: ?><span class="small text-muted">Waiting for the seller to prepare the parcel.</span><?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; else: echo empty_state('fa-motorcycle', 'No active jobs', 'When a customer picks you at checkout, the job appears here and you get a notification.'); endif; ?>

<?php if ($done): ?>
<h3 class="mt-5 mb-3">Completed</h3>
<div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>From</th><th>Fee</th></tr></thead><tbody>
<?php foreach ($done as $j): ?><tr><td><?= e($j['order_number']) ?></td><td><?= e($j['customer_name']) ?>, <?= e($j['town']) ?></td><td><?= e($j['shop_name']) ?></td><td><?= money($j['shipping_fee']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
