<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$c = row("SELECT u.*, cp.county, cp.town FROM users u LEFT JOIN customer_profiles cp ON cp.user_id = u.id WHERE u.id = ? AND u.role = 'customer'", [(int)get('id')]);
if (!$c) abort(404, 'Customer not found.');
$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC', [$c['id']]);
$addr = rows('SELECT * FROM shipping_addresses WHERE user_id = ?', [$c['id']]);
$dash = 'admin'; $active = 'customers'; $pageTitle = $c['full_name'];
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><a class="small" href="<?= url('admin/customers.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Customers</a><h1 class="mt-1"><?= e($c['full_name']) ?></h1></div><?= status_badge($c['status']) ?></div>
<div class="row g-4"><div class="col-xl-4"><div class="dash-card mb-4"><h3>Profile</h3><dl class="detail-list" style="grid-template-columns:80px 1fr"><dt>Email</dt><dd><?= e($c['email']) ?></dd><dt>Phone</dt><dd><?= e($c['phone']) ?></dd><dt>Location</dt><dd><?= e(trim(($c['town'] ?? '') . ', ' . ($c['county'] ?? ''), ', ')) ?: '—' ?></dd><dt>Joined</dt><dd><?= dt($c['created_at']) ?></dd><dt>Last login</dt><dd><?= dt($c['last_login']) ?></dd></dl></div>
  <div class="dash-card"><h3>Saved addresses</h3><?php foreach ($addr as $a): ?><div class="small mb-2"><strong><?= e($a['label']) ?></strong><br><?= e($a['address']) ?>, <?= e($a['town']) ?>, <?= e($a['county']) ?></div><?php endforeach; if (!$addr) echo '<p class="small text-muted mb-0">None saved.</p>'; ?></div></div>
  <div class="col-xl-8"><div class="dash-card"><h3>Orders (<?= count($orders) ?>)</h3><?php if ($orders): ?><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($orders as $o): ?><tr><td><a class="fw-medium" href="<?= url('admin/order.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a></td><td><?= dt($o['created_at'], 'd M Y') ?></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['payment_status']) ?></td><td><?= status_badge($o['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: echo '<p class="small text-muted mb-0">This customer has not placed any orders.</p>'; endif; ?></div></div></div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
