<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$id = (int)get('id', post('id'));
$o = row('SELECT * FROM orders WHERE id = ?', [$id]);
if (!$o) abort(404, 'Order not found.');

if (is_post()) {
    $act = post('action');
    if ($act === 'so_status') {
        $err = set_seller_order_status((int)post('so_id'), post('new_status'), ['reason' => post('reason', 'Updated by administrator'), 'courier' => post('courier')], true);
        flash($err ? 'error' : 'success', $err ?: 'Seller order updated.');
    } elseif ($act === 'record_payment') {
        $err = record_payment($id, post('method'), (float)post('amount'), post('reference'), post('status'), post('notes'), (int)$admin['id']);
        flash($err ? 'error' : 'success', $err ?: 'Payment recorded.');
    } elseif ($act === 'pay_status') {
        $err = set_payment_status((int)post('payment_id'), post('status'), (int)$admin['id']);
        flash($err ? 'error' : 'success', $err ?: 'Payment updated.');
    }
    redirect('admin/order.php?id=' . $id);
}
$subs = rows('SELECT so.*, s.name AS shop_name, s.id AS sid, sd.courier, sd.tracking_number FROM seller_orders so JOIN seller_shops s ON s.id = so.shop_id LEFT JOIN shipping_details sd ON sd.seller_order_id = so.id WHERE so.order_id = ?', [$id]);
$items = []; foreach (rows('SELECT * FROM order_items WHERE order_id = ?', [$id]) as $i) $items[$i['seller_order_id']][] = $i;
$payments = rows('SELECT p.*, u.full_name AS rec FROM payments p LEFT JOIN users u ON u.id = p.recorded_by WHERE p.order_id = ? ORDER BY p.id', [$id]);
$paid = (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE order_id = ? AND status='confirmed'", [$id]);
$dash = 'admin'; $active = 'orders'; $pageTitle = 'Order ' . $o['order_number'];
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><a class="small" href="<?= url('admin/orders.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>All orders</a><h1 class="mt-1">Order <?= e($o['order_number']) ?></h1><span class="text-muted small"><?= dt($o['created_at']) ?></span></div><div class="d-flex gap-2"><?= status_badge($o['status']) ?> <?= status_badge($o['payment_status']) ?></div></div>
<div class="row g-4">
  <div class="col-xl-8">
    <?php foreach ($subs as $so): $closed = in_array($so['status'], ['rejected', 'cancelled', 'delivered'], true); ?>
    <div class="dash-card mb-4"><h3><span><a href="<?= url('admin/seller.php?id=' . (int)$so['sid']) ?>"><?= e($so['shop_name']) ?></a> <?= status_badge($so['status']) ?></span><span class="fw-normal text-muted small"><?= money($so['total']) ?></span></h3>
      <?php foreach ($items[$so['id']] ?? [] as $i): ?><div class="d-flex justify-content-between small py-1 border-bottom"><span><?= e($i['product_name']) ?> × <?= (int)$i['quantity'] ?></span><span><?= money($i['line_total']) ?></span></div><?php endforeach; ?>
      <?php if ($so['courier'] || $so['tracking_number']): ?><div class="small mt-2 text-muted"><i class="fa-solid fa-truck me-1"></i><?= e($so['courier']) ?> <?= $so['tracking_number'] ? '· ' . e($so['tracking_number']) : '' ?></div><?php endif; ?>
      <?php if ($so['rejection_reason']): ?><div class="small mt-2 text-danger">Reason: <?= e($so['rejection_reason']) ?></div><?php endif; ?>
      <?php if (!$closed): ?><form method="post" class="row g-2 mt-2 align-items-end"><?= csrf_field() ?><input type="hidden" name="action" value="so_status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="so_id" value="<?= (int)$so['id'] ?>">
        <div class="col-md-4"><label class="form-label small mb-1">Override status</label><select class="form-select form-select-sm" name="new_status"><?php foreach (SO_STATUSES as $s): if ($s === $so['status']) continue; ?><option value="<?= $s ?>"><?= ucfirst($s === 'ready' ? 'ready for dispatch' : $s) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><input class="form-control form-control-sm" name="reason" placeholder="Reason / note (rejections)"></div><div class="col-md-3"><input class="form-control form-control-sm" name="courier" placeholder="Courier (if dispatching)"></div>
        <div class="col-md-1 d-grid"><button class="btn btn-brand btn-sm">Set</button></div></form><?php endif; ?></div>
    <?php endforeach; ?>

    <div class="dash-card"><h3>Payment records <span class="fw-normal small text-muted">Confirmed <?= money($paid) ?> of <?= money($o['total']) ?></span></h3>
      <?php if ($payments): ?><div class="table-responsive"><table class="table"><thead><tr><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th>Recorded by</th><th></th></tr></thead><tbody>
        <?php foreach ($payments as $p): ?><tr><td><?= $p['method'] === 'mpesa' ? 'M-Pesa' : 'COD' ?></td><td><?= e($p['reference'] ?: '—') ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td><td class="small text-muted"><?= e($p['rec'] ?: '—') ?></td>
          <td class="text-end"><form method="post" class="d-flex gap-1 justify-content-end"><?= csrf_field() ?><input type="hidden" name="action" value="pay_status"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
            <select class="form-select form-select-sm w-auto" name="status"><?php foreach (['pending', 'confirmed', 'failed', 'cancelled'] as $s): ?><option <?= $p['status'] === $s ? 'selected' : '' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm">Update</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
      <form method="post" class="row g-2 mt-1 pt-3 border-top"><?= csrf_field() ?><input type="hidden" name="action" value="record_payment"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="col-12 small fw-medium">Record a manual payment</div>
        <div class="col-md-3"><select class="form-select form-select-sm" name="method"><option value="mpesa" <?= $o['payment_method'] === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option><option value="cod" <?= $o['payment_method'] === 'cod' ? 'selected' : '' ?>>Cash on delivery</option></select></div>
        <div class="col-md-3"><input class="form-control form-control-sm" type="number" step="1" min="1" name="amount" value="<?= e(max(0, $o['total'] - $paid)) ?>" placeholder="Amount"></div>
        <div class="col-md-3"><input class="form-control form-control-sm" name="reference" maxlength="12" placeholder="M-Pesa code e.g. QWE1A2B3CD"></div>
        <div class="col-md-3"><select class="form-select form-select-sm" name="status"><option value="confirmed">Confirmed</option><option value="pending">Pending</option><option value="failed">Failed</option></select></div>
        <div class="col-md-9"><input class="form-control form-control-sm" name="notes" maxlength="255" placeholder="Notes (optional)"></div><div class="col-md-3 d-grid"><button class="btn btn-brand btn-sm">Record payment</button></div></form></div>
  </div>
  <div class="col-xl-4">
    <div class="dash-card mb-4"><h3>Customer</h3><dl class="detail-list" style="grid-template-columns:80px 1fr"><dt>Name</dt><dd><a href="<?= url('admin/customer.php?id=' . (int)$o['user_id']) ?>"><?= e($o['customer_name']) ?></a></dd><dt>Phone</dt><dd><?= e($o['phone']) ?></dd><dt>Email</dt><dd><?= e($o['email']) ?></dd><dt>Deliver</dt><dd><?= e($o['address']) ?>, <?= e($o['town']) ?>, <?= e($o['county']) ?></dd><?php if ($o['notes']): ?><dt>Notes</dt><dd><?= e($o['notes']) ?></dd><?php endif; ?></dl></div>
    <div class="dash-card"><h3>Totals</h3><div class="summary-row"><span>Subtotal</span><span><?= money($o['subtotal']) ?></span></div><div class="summary-row"><span>Shipping (<?= e($o["delivery_label"] ?? "Standard delivery") ?>)</span><span><?= money($o['shipping_total']) ?></span></div><div class="summary-row total"><span>Total</span><span><?= money($o['total']) ?></span></div></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
