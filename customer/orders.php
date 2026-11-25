<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$orders = rows('SELECT o.*, (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS items FROM orders o WHERE o.user_id = ? ORDER BY o.created_at DESC', [$u['id']]);
account_start('orders', 'My orders');
?>
<div class="page-actions"><h1>My orders</h1></div>
<?php if ($orders): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $o): ?><tr><td class="fw-medium"><?= e($o['order_number']) ?></td><td><?= dt($o['created_at'], 'd M Y') ?></td><td><?= (int)$o['items'] ?></td><td><?= money($o['total']) ?></td>
  <td><?= status_badge($o['payment_status']) ?></td><td><?= status_badge($o['status']) ?></td><td class="text-end"><a class="btn btn-ghost btn-sm" href="<?= url('customer/order.php?id=' . (int)$o['id']) ?>">View</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-box-open', 'No orders yet', 'Your purchases will appear here.', 'Start shopping', 'products.php'); endif; ?>
<?php account_end(); ?>
