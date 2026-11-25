<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$stats = row("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN status NOT IN ('cancelled') THEN total END),0) spent, SUM(status IN ('pending','processing','shipped')) active FROM orders WHERE user_id = ?", [$u['id']]);
$recent = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 4', [$u['id']]);
$wish = (int)val('SELECT COUNT(*) FROM wishlists WHERE user_id = ?', [$u['id']]);
account_start('index', 'My account');
?>
<div class="page-actions"><h1>Hello, <?= e(explode(' ', $u['full_name'])[0]) ?> 👋</h1><a class="btn btn-brand btn-sm" href="<?= url('products.php') ?>">Continue shopping</a></div>
<div class="stat-grid">
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-box"></i></div><div class="stat__label">Total orders</div><div class="stat__value"><?= (int)$stats['n'] ?></div></div>
  <div class="stat stat--accent"><div class="stat__icon"><i class="fa-solid fa-truck"></i></div><div class="stat__label">In progress</div><div class="stat__value"><?= (int)$stats['active'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-heart"></i></div><div class="stat__label">Wishlist</div><div class="stat__value"><?= $wish ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-wallet"></i></div><div class="stat__label">Total spent</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($stats['spent']) ?></div></div>
</div>
<div class="dash-card"><h3>Recent orders <a href="<?= url('customer/orders.php') ?>">View all</a></h3>
<?php if ($recent): ?><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($recent as $o): ?><tr><td class="fw-medium"><?= e($o['order_number']) ?></td><td><?= dt($o['created_at'], 'd M Y') ?></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td><td class="text-end"><a class="btn btn-ghost btn-sm" href="<?= url('customer/order.php?id=' . (int)$o['id']) ?>">Track</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: echo empty_state('fa-box-open', 'No orders yet', 'When you place an order it will show up here.', 'Browse products', 'products.php'); endif; ?></div>
<?php account_end(); ?>
