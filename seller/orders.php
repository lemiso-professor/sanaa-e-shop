<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$f = get('status');
$where = 'so.shop_id = ?'; $params = [$shop['id']];
if (in_array($f, SO_STATUSES, true)) { $where .= ' AND so.status = ?'; $params[] = $f; }
$orders = rows("SELECT so.*, o.order_number, o.customer_name, o.county, o.town, o.payment_method, o.payment_status,
                (SELECT SUM(quantity) FROM order_items oi WHERE oi.seller_order_id = so.id) AS qty
                FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE $where ORDER BY so.created_at DESC", $params);
$dash = 'seller'; $active = 'orders'; $pageTitle = 'Orders';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Orders</h1></div>
<div class="chip-row mb-3"><a class="chip <?= $f === '' ? 'active' : '' ?>" href="?">All</a><?php foreach (SO_STATUSES as $s): ?><a class="chip <?= $f === $s ? 'active' : '' ?>" href="?status=<?= $s ?>"><?= e($s === 'ready' ? 'Ready for dispatch' : ucfirst($s)) ?></a><?php endforeach; ?></div>
<?php if ($orders): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Deliver to</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td class="fw-medium"><?= e($o['order_number']) ?><div class="small text-muted"><?= dt($o['created_at'], 'd M, H:i') ?></div></td><td><?= e($o['customer_name']) ?></td><td><?= e($o['town']) ?>, <?= e($o['county']) ?></td><td><?= (int)$o['qty'] ?></td><td><?= money($o['total']) ?></td>
  <td><?= $o['payment_method'] === 'mpesa' ? 'M-Pesa' : 'COD' ?> <?= status_badge($o['payment_status']) ?></td><td><?= status_badge($o['status']) ?></td><td class="text-end"><a class="btn btn-<?= $o['status'] === 'pending' ? 'brand' : 'ghost' ?> btn-sm" href="<?= url('seller/order.php?id=' . (int)$o['id']) ?>"><?= $o['status'] === 'pending' ? 'Review' : 'Manage' ?></a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-receipt', 'No orders found', 'Orders containing your products will appear here.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
