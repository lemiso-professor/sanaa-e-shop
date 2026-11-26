<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$id = (int)get('id', post('id'));
// Ownership: the seller order must belong to the logged-in seller's shop.
$so = row('SELECT so.*, o.order_number, o.customer_name, o.phone, o.email, o.county, o.town, o.address, o.notes, o.payment_method, o.payment_status, o.created_at AS ordered_at
           FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE so.id = ? AND so.shop_id = ?', [$id, $shop['id']]);
if (!$so) abort(404, 'Order not found.');

if (is_post()) {
    $act = post('action');
    if ($act === 'status') {
        $err = set_seller_order_status($id, post('new_status'), ['reason' => post('reason'), 'courier' => post('courier'), 'tracking_number' => post('tracking_number'), 'tracking_url' => post('tracking_url'), 'notes' => post('ship_notes')]);
        flash($err ? 'error' : 'success', $err ?: 'Order updated.');
    } elseif ($act === 'shipping') {
        if (in_array($so['status'], ['rejected', 'cancelled'], true)) flash('error', 'This order is closed.');
        else {
            $url = post('tracking_url');
            if ($url !== '' && !preg_match('#^https?://#i', $url)) { flash('error', 'Tracking link must start with http:// or https://'); redirect('seller/order.php?id=' . $id); }
            save_shipping($id, ['courier' => post('courier'), 'tracking_number' => post('tracking_number'), 'tracking_url' => $url, 'notes' => post('ship_notes')]);
            flash('success', 'Delivery details saved.');
        }
    }
    redirect('seller/order.php?id=' . $id);
}
$items = rows('SELECT oi.*, (SELECT filename FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY is_primary DESC, id LIMIT 1) AS image FROM order_items oi WHERE seller_order_id = ?', [$id]);
$ship = row('SELECT * FROM shipping_details WHERE seller_order_id = ?', [$id]) ?: [];
$next = SELLER_FLOW[$so['status']] ?? [];
$labels = ['accepted' => 'Accept order', 'rejected' => 'Reject order', 'processing' => 'Mark as Processing', 'ready' => 'Mark Ready for Dispatch', 'dispatched' => 'Mark as Dispatched', 'delivered' => 'Mark as Delivered'];
$dash = 'seller'; $active = 'orders'; $pageTitle = 'Order ' . $so['order_number'];
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><a class="small" href="<?= url('seller/orders.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>All orders</a><h1 class="mt-1">Order <?= e($so['order_number']) ?></h1></div><div><?= status_badge($so['status']) ?></div></div>
<div class="row g-4">
  <div class="col-xl-8">
    <div class="dash-card mb-4"><h3>Items in your shop</h3>
      <?php foreach ($items as $i): ?><div class="d-flex gap-3 align-items-center py-2 border-bottom"><img class="thumb" src="<?= e(upload_url('products', $i['image'])) ?>" alt=""><div class="flex-grow-1"><div class="fw-medium"><?= e($i['product_name']) ?></div><div class="small text-muted"><?= money($i['price']) ?> × <?= (int)$i['quantity'] ?></div></div><strong><?= money($i['line_total']) ?></strong></div><?php endforeach; ?>
      <div class="text-end mt-3 small text-muted">Items <?= money($so['subtotal']) ?> · Delivery fee <?= money($so['shipping_fee']) ?><div class="fs-5 text-dark fw-semibold"><?= money($so['total']) ?></div></div></div>

    <?php if (in_array($so['status'], ['rejected', 'cancelled'], true)): ?><div class="alert alert-danger">This order was <?= e($so['status']) ?>.<?= $so['rejection_reason'] ? ' Reason: ' . e($so['rejection_reason']) : '' ?></div>
    <?php elseif ($so['status'] === 'delivered'): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>This order has been delivered. Well done!</div>
    <?php else: ?>
    <div class="dash-card"><h3>Update order</h3>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($next as $n): if ($n === 'rejected' || $n === 'dispatched') continue; ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="new_status" value="<?= $n ?>"><button class="btn btn-brand"><?= e($labels[$n]) ?></button></form>
        <?php endforeach; ?>
      </div>
      <?php if (in_array('rejected', $next, true)): ?>
        <form method="post" class="border-top pt-3" data-confirm="Reject this order? Stock will be returned and the customer notified."><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="new_status" value="rejected">
          <label class="form-label">Reject with a reason</label><div class="input-group"><input class="form-control" name="reason" maxlength="255" placeholder="e.g. Item out of stock" required><button class="btn btn-outline-danger">Reject</button></div></form>
      <?php endif; ?>
      <?php if (in_array('dispatched', $next, true)): ?>
        <form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="new_status" value="dispatched">
          <div class="col-md-6"><label class="form-label">Courier / delivery method</label><input class="form-control" name="courier" value="<?= e($ship['courier'] ?? '') ?>" placeholder="e.g. Wells Fargo, Easy Coach, own rider" required></div>
          <div class="col-md-6"><label class="form-label">Tracking number</label><input class="form-control" name="tracking_number" value="<?= e($ship['tracking_number'] ?? '') ?>" placeholder="Optional"></div>
          <div class="col-md-6"><label class="form-label">Tracking link</label><input class="form-control" name="tracking_url" value="<?= e($ship['tracking_url'] ?? '') ?>" placeholder="https://… (optional)"></div>
          <div class="col-md-6"><label class="form-label">Notes for customer</label><input class="form-control" name="ship_notes" value="<?= e($ship['notes'] ?? '') ?>" placeholder="Optional"></div>
          <div class="col-12"><button class="btn btn-accent"><i class="fa-solid fa-truck me-1"></i>Mark as Dispatched</button></div></form>
      <?php elseif ($so['status'] === 'dispatched'): ?>
        <form method="post" class="row g-3 border-top pt-3"><?= csrf_field() ?><input type="hidden" name="action" value="shipping"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="col-md-4"><input class="form-control" name="courier" value="<?= e($ship['courier'] ?? '') ?>" placeholder="Courier"></div><div class="col-md-4"><input class="form-control" name="tracking_number" value="<?= e($ship['tracking_number'] ?? '') ?>" placeholder="Tracking number"></div><div class="col-md-4"><input class="form-control" name="tracking_url" value="<?= e($ship['tracking_url'] ?? '') ?>" placeholder="Tracking link"></div>
          <div class="col-12"><button class="btn btn-ghost btn-sm">Update delivery details</button></div></form>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-xl-4">
    <div class="dash-card mb-4"><h3>Customer &amp; delivery</h3><dl class="detail-list" style="grid-template-columns:90px 1fr">
      <dt>Name</dt><dd><?= e($so['customer_name']) ?></dd><dt>Phone</dt><dd><a href="tel:<?= e($so['phone']) ?>"><?= e($so['phone']) ?></a></dd><dt>Email</dt><dd><?= e($so['email']) ?></dd>
      <dt>Address</dt><dd><?= e($so['address']) ?><br><?= e($so['town']) ?>, <?= e($so['county']) ?></dd><?php if ($so['notes']): ?><dt>Notes</dt><dd><?= e($so['notes']) ?></dd><?php endif; ?></dl></div>
    <div class="dash-card"><h3>Payment &amp; shipping</h3><dl class="detail-list" style="grid-template-columns:90px 1fr">
      <dt>Method</dt><dd><?= $so['payment_method'] === 'mpesa' ? 'M-Pesa' : 'Cash on delivery' ?></dd><dt>Payment</dt><dd><?= status_badge($so['payment_status']) ?></dd><dt>Ordered</dt><dd><?= dt($so["ordered_at"]) ?></dd><dt>Delivery</dt><dd><?= order_delivery_html((int)$so["order_id"]) ?></dd>
      <?php if (!empty($ship['courier'])): ?><dt>Courier</dt><dd><?= e($ship['courier']) ?></dd><?php endif; ?><?php if (!empty($ship['tracking_number'])): ?><dt>Tracking</dt><dd><?= e($ship['tracking_number']) ?></dd><?php endif; ?></dl></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
