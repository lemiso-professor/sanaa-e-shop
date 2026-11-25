<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if (is_post()) {
    $act = post('action');
    if ($act === 'pay_status') { $err = set_payment_status((int)post('payment_id'), post('status'), (int)$admin['id']); flash($err ? 'error' : 'success', $err ?: 'Payment updated.'); }
    elseif ($act === 'record') {
        $oid = (int)val('SELECT id FROM orders WHERE order_number = ?', [strtoupper(post('order_number'))]);
        $err = $oid ? record_payment($oid, post('method'), (float)post('amount'), post('reference'), post('status'), post('notes'), (int)$admin['id']) : 'No order found with that order number.';
        flash($err ? 'error' : 'success', $err ?: 'Payment recorded.');
    }
    redirect('admin/payments.php');
}
$f = get('status'); $m = get('method');
$where = ['1=1']; $params = [];
if (in_array($f, ['pending', 'confirmed', 'failed', 'cancelled'], true)) { $where[] = 'p.status = ?'; $params[] = $f; }
if (in_array($m, ['cod', 'mpesa'], true)) { $where[] = 'p.method = ?'; $params[] = $m; }
$list = rows('SELECT p.*, o.order_number, o.customer_name, u.full_name AS rec FROM payments p JOIN orders o ON o.id = p.order_id LEFT JOIN users u ON u.id = p.recorded_by WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC LIMIT 200', $params);
$sum = row("SELECT COALESCE(SUM(CASE WHEN status='confirmed' THEN amount END),0) confirmed, COALESCE(SUM(CASE WHEN status='pending' THEN amount END),0) pending FROM payments");
$dash = 'admin'; $active = 'payments'; $pageTitle = 'Payments';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Payments</h1></div>
<div class="stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))"><div class="stat"><div class="stat__icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat__label">Confirmed</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($sum['confirmed']) ?></div></div>
  <div class="stat stat--accent"><div class="stat__icon"><i class="fa-solid fa-clock"></i></div><div class="stat__label">Awaiting confirmation</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($sum['pending']) ?></div></div></div>
<div class="row g-4">
  <div class="col-xl-8">
    <form class="d-flex gap-2 mb-3" method="get"><select class="form-select w-auto" name="status"><option value="">Any status</option><?php foreach (['pending', 'confirmed', 'failed', 'cancelled'] as $s): ?><option <?= $f === $s ? 'selected' : '' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select>
      <select class="form-select w-auto" name="method"><option value="">Any method</option><option value="mpesa" <?= $m === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option><option value="cod" <?= $m === 'cod' ? 'selected' : '' ?>>COD</option></select><button class="btn btn-brand">Filter</button></form>
    <?php if ($list): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
    <?php foreach ($list as $p): ?><tr><td><a class="fw-medium" href="<?= url('admin/order.php?id=' . (int)$p['order_id']) ?>"><?= e($p['order_number']) ?></a><div class="small text-muted"><?= e($p['customer_name']) ?></div></td><td><?= $p['method'] === 'mpesa' ? 'M-Pesa' : 'COD' ?></td><td><?= e($p['reference'] ?: '—') ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td><td class="small text-muted"><?= dt($p['created_at'], 'd M, H:i') ?></td>
      <td class="text-end"><form method="post" class="d-flex gap-1 justify-content-end"><?= csrf_field() ?><input type="hidden" name="action" value="pay_status"><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>"><select class="form-select form-select-sm w-auto" name="status"><?php foreach (['pending', 'confirmed', 'failed', 'cancelled'] as $s): ?><option <?= $p['status'] === $s ? 'selected' : '' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm">Save</button></form></td></tr><?php endforeach; ?></tbody></table></div></div>
    <?php else: echo empty_state('fa-credit-card', 'No payment records', 'Payments are created when customers place orders.'); endif; ?>
  </div>
  <div class="col-xl-4"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="record"><h3 class="mb-3">Record manual payment</h3>
    <div class="mb-3"><label class="form-label">Order number</label><input class="form-control" name="order_number" placeholder="SE240101ABCDEF" required></div>
    <div class="row g-3 mb-3"><div class="col-6"><label class="form-label">Method</label><select class="form-select" name="method"><option value="mpesa">M-Pesa</option><option value="cod">Cash on delivery</option></select></div><div class="col-6"><label class="form-label">Amount (KES)</label><input class="form-control" type="number" min="1" name="amount" required></div></div>
    <div class="mb-3"><label class="form-label">M-Pesa transaction code</label><input class="form-control" name="reference" maxlength="12" placeholder="e.g. QWE1A2B3CD"></div>
    <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="confirmed">Confirmed</option><option value="pending">Pending</option><option value="failed">Failed / cancelled</option></select></div>
    <div class="mb-3"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="255"></div><button class="btn btn-brand w-100">Record payment</button></form></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
