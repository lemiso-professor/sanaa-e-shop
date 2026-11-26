<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$id = (int)get('id', post('id'));
$o = row('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $u['id']]);   // ownership check
if (!$o) abort(404, 'Order not found.');

if (is_post() && post('action') === 'cancel') {
    if (!customer_can_cancel($id)) { flash('error', 'This order can no longer be cancelled because a seller has already started processing it.'); }
    else {
        foreach (rows("SELECT id FROM seller_orders WHERE order_id = ? AND status = 'pending'", [$id]) as $so) set_seller_order_status((int)$so['id'], 'cancelled', ['reason' => 'Cancelled by customer'], true);
        notify_admins('Order cancelled', 'Customer cancelled order ' . $o['order_number'], 'admin/order.php?id=' . $id);
        flash('success', 'Your order has been cancelled.');
    }
    redirect('customer/order.php?id=' . $id);
}

$subs = rows('SELECT so.*, s.name AS shop_name, s.slug AS shop_slug, sd.courier, sd.tracking_number, sd.tracking_url, sd.dispatched_at, sd.delivered_at
              FROM seller_orders so JOIN seller_shops s ON s.id = so.shop_id LEFT JOIN shipping_details sd ON sd.seller_order_id = so.id WHERE so.order_id = ?', [$id]);
$items = []; foreach (rows('SELECT oi.*, (SELECT filename FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY is_primary DESC, id LIMIT 1) AS image FROM order_items oi WHERE order_id = ?', [$id]) as $i) $items[$i['seller_order_id']][] = $i;
$payments = rows('SELECT * FROM payments WHERE order_id = ? ORDER BY id', [$id]);
$steps = ['pending' => 'Placed', 'accepted' => 'Accepted', 'processing' => 'Preparing', 'ready' => 'Ready', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered'];
$rank = array_flip(array_keys($steps));

account_start('orders', 'Order ' . $o['order_number']);
?>
<div class="page-actions"><div><a class="small" href="<?= url('customer/orders.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>All orders</a><h1 class="mt-1">Order <?= e($o['order_number']) ?></h1>
  <span class="text-muted small">Placed <?= dt($o['created_at']) ?></span></div><div><?= status_badge($o['status']) ?></div></div>
<?php if (get('placed')): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>Thank you! Each seller has been notified and will confirm your items.
  <?php if ($o['payment_method'] === 'mpesa'): ?><br><strong>M-Pesa:</strong> send <?= money($o['total']) ?> to Till <b><?= e(setting('mpesa_till')) ?></b> (<?= e(setting('mpesa_name')) ?>) using <b><?= e($o['order_number']) ?></b> as the reference. We'll confirm your payment manually.<?php endif; ?></div><?php endif; ?>

<?php foreach ($subs as $so): $cur = $rank[$so['status']] ?? -1; $closed = in_array($so['status'], ['rejected', 'cancelled'], true); ?>
<div class="panel mb-4">
  <div class="d-flex justify-content-between flex-wrap gap-2"><div><span class="eyebrow">Sold by</span><h3 class="mb-0"><a href="<?= url('shop.php?slug=' . urlencode($so['shop_slug'])) ?>"><?= e($so['shop_name']) ?></a></h3></div><div><?= status_badge($so['status']) ?></div></div>
  <?php if ($closed): ?><div class="alert alert-danger mt-3 mb-0 small">This part of your order was <?= e($so['status']) ?>.<?= $so['rejection_reason'] ? ' Reason: ' . e($so['rejection_reason']) : '' ?> Any stock was released and you will not be charged for these items.</div>
  <?php else: ?><div class="timeline"><?php foreach ($steps as $k => $l): ?><div class="st <?= $rank[$k] <= $cur ? 'done' : '' ?>"><i class="fa-solid <?= $rank[$k] <= $cur ? 'fa-check' : 'fa-circle' ?>"></i><?= e($l) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?php if ($so['courier'] || $so['tracking_number']): ?><div class="small mt-3 p-3 rounded" style="background:var(--forest-100)"><i class="fa-solid fa-truck me-2"></i><strong>Delivery:</strong> <?= e($so['courier']) ?><?= $so['tracking_number'] ? ' · Tracking: <b>' . e($so['tracking_number']) . '</b>' : '' ?>
    <?php if ($so['tracking_url'] && preg_match('#^https?://#i', $so['tracking_url'])): ?> · <a href="<?= e($so['tracking_url']) ?>" target="_blank" rel="noopener noreferrer">Track parcel</a><?php endif; ?></div><?php endif; ?>
  <div class="mt-3"><?php foreach ($items[$so['id']] ?? [] as $i): ?>
    <div class="d-flex gap-3 align-items-center py-2 border-top"><img class="thumb" src="<?= e(upload_url('products', $i['image'])) ?>" alt=""><div class="flex-grow-1"><?php if ($i['product_id']): ?><a class="fw-medium text-dark" href="<?= url('product.php?id=' . (int)$i['product_id']) ?>"><?= e($i['product_name']) ?></a><?php else: ?><span class="fw-medium"><?= e($i['product_name']) ?></span><?php endif; ?><div class="small text-muted"><?= money($i['price']) ?> × <?= (int)$i['quantity'] ?></div></div>
      <div class="fw-medium"><?= money($i['line_total']) ?></div>
      <?php if ($so['status'] === 'delivered' && $i['product_id']): ?><a class="btn btn-ghost btn-sm" href="<?= url('product.php?id=' . (int)$i['product_id'] . '#reviews') ?>">Review</a><?php endif; ?></div>
  <?php endforeach; ?></div>
  <div class="text-end small text-muted mt-2">Items <?= money($so['subtotal']) ?> · Delivery <?= money($so['shipping_fee']) ?> · <strong class="text-dark">Seller total <?= money($so['total']) ?></strong></div>
</div>
<?php endforeach; ?>

<div class="row g-4">
  <div class="col-md-6"><div class="dash-card"><h3>Delivery details</h3><dl class="detail-list"><dt>Name</dt><dd><?= e($o['customer_name']) ?></dd><dt>Phone</dt><dd><?= e($o['phone']) ?></dd><dt>Address</dt><dd><?= e($o['address']) ?>, <?= e($o['town']) ?>, <?= e($o['county']) ?></dd><?php if ($o['notes']): ?><dt>Notes</dt><dd><?= e($o['notes']) ?></dd><?php endif; ?></dl></div></div>
  <div class="col-md-6"><div class="dash-card"><h3>Payment</h3>
    <dl class="detail-list"><dt>Method</dt><dd><?= $o['payment_method'] === 'mpesa' ? 'M-Pesa' : 'Cash on delivery' ?></dd><dt>Status</dt><dd><?= status_badge($o['payment_status']) ?></dd><dt>Subtotal</dt><dd><?= money($o['subtotal']) ?></dd><dt>Delivery</dt><dd><?= order_delivery_html((int)$o["id"]) ?></dd><dt>Shipping</dt><dd><?= money($o["shipping_total"]) ?></dd><dt>Total</dt><dd><strong><?= money($o['total']) ?></strong></dd>
    <?php foreach ($payments as $p): if ($p['reference']): ?><dt>M-Pesa code</dt><dd><?= e($p['reference']) ?></dd><?php endif; endforeach; ?></dl></div></div>
</div>
<?php if (customer_can_cancel($id)): ?><div class="mt-4"><?= confirm_button(url('customer/order.php'), ['action' => 'cancel', 'id' => $id], 'Cancel order', 'Cancel this order? Items will be returned to stock.', 'btn-outline-danger') ?></div><?php endif; ?>
<?php account_end(); ?>
