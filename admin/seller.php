<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$shop = row('SELECT s.*, u.full_name, u.email, u.phone AS user_phone FROM seller_shops s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [(int)get('id')]);
if (!$shop) abort(404, 'Seller not found.');
$sid = (int)$shop['id'];
$st = row("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='delivered') done, SUM(status IN ('rejected','cancelled')) lost,
           COALESCE(SUM(CASE WHEN status NOT IN ('rejected','cancelled') THEN subtotal END),0) sales FROM seller_orders WHERE shop_id = ?", [$sid]);
$prods = rows("SELECT p.id, p.name, p.status, p.stock, p.price, COALESCE(SUM(oi.quantity),0) units
               FROM products p LEFT JOIN order_items oi ON oi.product_id = p.id AND oi.seller_order_id IN (SELECT id FROM seller_orders WHERE status NOT IN ('rejected','cancelled'))
               WHERE p.shop_id = ? GROUP BY p.id, p.name, p.status, p.stock, p.price ORDER BY units DESC, p.name", [$sid]);
$orders = rows('SELECT so.*, o.order_number, o.customer_name FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE so.shop_id = ? ORDER BY so.created_at DESC LIMIT 10', [$sid]);
$rating = row('SELECT ROUND(AVG(r.rating),1) a, COUNT(*) n FROM reviews r JOIN products p ON p.id = r.product_id WHERE p.shop_id = ?', [$sid]);
$dash = 'admin'; $active = 'sellers'; $pageTitle = $shop['name'];
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><a class="small" href="<?= url('admin/sellers.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>All sellers</a><h1 class="mt-1"><?= e($shop['name']) ?></h1><span class="text-muted small"><?= e($shop['full_name']) ?> · <?= e($shop['email']) ?> · <?= e($shop['user_phone']) ?></span></div>
  <div class="d-flex gap-2 align-items-center"><?= status_badge($shop['status']) ?><a class="btn btn-ghost btn-sm" target="_blank" href="<?= url('shop.php?slug=' . urlencode($shop['slug'])) ?>">View shop</a></div></div>
<div class="stat-grid">
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-coins"></i></div><div class="stat__label">Sales</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($st['sales']) ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-receipt"></i></div><div class="stat__label">Orders</div><div class="stat__value"><?= (int)$st['total'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat__label">Delivered</div><div class="stat__value"><?= (int)$st['done'] ?></div></div>
  <div class="stat stat--accent"><div class="stat__icon"><i class="fa-solid fa-ban"></i></div><div class="stat__label">Rejected / cancelled</div><div class="stat__value"><?= (int)$st['lost'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-star"></i></div><div class="stat__label">Avg rating</div><div class="stat__value"><?= $rating['n'] ? e($rating['a']) : '—' ?></div></div>
</div>
<div class="row g-4">
  <div class="col-xl-6"><div class="dash-card"><h3>Products</h3><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Status</th><th>Stock</th><th>Sold</th></tr></thead><tbody>
    <?php foreach ($prods as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= status_badge($p['status']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= (int)$p['units'] ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-xl-6"><div class="dash-card"><h3>Recent orders</h3><?php if ($orders): ?><div class="table-responsive"><table class="table"><tbody>
    <?php foreach ($orders as $o): ?><tr><td><a href="<?= url('admin/order.php?id=' . (int)$o['order_id']) ?>"><?= e($o['order_number']) ?></a><div class="small text-muted"><?= e($o['customer_name']) ?></div></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: echo '<p class="small text-muted mb-0">No orders yet.</p>'; endif; ?></div></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
