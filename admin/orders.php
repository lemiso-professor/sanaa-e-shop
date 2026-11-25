<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$f = get('status'); $ps = get('payment'); $q = get('q'); $from = get('from'); $to = get('to');
$where = ['1=1']; $params = [];
if (in_array($f, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) { $where[] = 'o.status = ?'; $params[] = $f; }
if (in_array($ps, ['pending', 'confirmed', 'failed', 'cancelled'], true)) { $where[] = 'o.payment_status = ?'; $params[] = $ps; }
if ($q !== '') { $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.email LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if ($from !== '' && strtotime($from)) { $where[] = 'DATE(o.created_at) >= ?'; $params[] = $from; }
if ($to !== '' && strtotime($to)) { $where[] = 'DATE(o.created_at) <= ?'; $params[] = $to; }
$W = implode(' AND ', $where);
$pg = paginate((int)val("SELECT COUNT(*) FROM orders o WHERE $W", $params), 15, (int)get('page', '1'));
$orders = rows("SELECT o.*, (SELECT COUNT(*) FROM seller_orders so WHERE so.order_id = o.id) AS sellers FROM orders o WHERE $W ORDER BY o.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);
$dash = 'admin'; $active = 'orders'; $pageTitle = 'Orders';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>All orders</h1></div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-3"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Order no., name or email"></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?><option <?= $f === $s ? 'selected' : '' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><select class="form-select" name="payment"><option value="">Any payment</option><?php foreach (['pending', 'confirmed', 'failed', 'cancelled'] as $s): ?><option <?= $ps === $s ? 'selected' : '' ?> value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="<?= e($from) ?>" title="From"></div><div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="<?= e($to) ?>" title="To"></div>
  <div class="col-md-1 d-grid"><button class="btn btn-brand">Go</button></div></form>
<?php if ($orders): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Sellers</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td class="fw-medium"><?= e($o['order_number']) ?><div class="small text-muted"><?= dt($o['created_at'], 'd M Y, H:i') ?></div></td><td><?= e($o['customer_name']) ?><div class="small text-muted"><?= e($o['county']) ?></div></td><td><?= (int)$o['sellers'] ?></td><td><?= money($o['total']) ?></td>
  <td><?= $o['payment_method'] === 'mpesa' ? 'M-Pesa' : 'COD' ?> <?= status_badge($o['payment_status']) ?></td><td><?= status_badge($o['status']) ?></td><td class="text-end"><a class="btn btn-ghost btn-sm" href="<?= url('admin/order.php?id=' . (int)$o['id']) ?>">Open</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?= pager($pg) ?>
<?php else: echo empty_state('fa-receipt', 'No orders found', 'Try adjusting the filters.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
