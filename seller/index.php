<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$sid = (int)$shop['id'];

$st = row("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='delivered') done,
           COALESCE(SUM(CASE WHEN status NOT IN ('rejected','cancelled') THEN subtotal END),0) sales FROM seller_orders WHERE shop_id = ?", [$sid]);
$prod = row("SELECT COUNT(*) total, SUM(status='pending') pending FROM products WHERE shop_id = ?", [$sid]);
$recent = rows('SELECT so.*, o.order_number, o.customer_name FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE so.shop_id = ? ORDER BY so.created_at DESC LIMIT 6', [$sid]);
$perf = rows("SELECT p.id, p.name, COALESCE(SUM(oi.quantity),0) units, COALESCE(SUM(oi.line_total),0) revenue
              FROM products p LEFT JOIN order_items oi ON oi.product_id = p.id AND oi.seller_order_id IN (SELECT id FROM seller_orders WHERE shop_id = ? AND status NOT IN ('rejected','cancelled'))
              WHERE p.shop_id = ? GROUP BY p.id, p.name ORDER BY units DESC, p.name LIMIT 5", [$sid, $sid]);
$days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach (rows("SELECT DATE(created_at) d, SUM(subtotal) s FROM seller_orders WHERE shop_id = ? AND status NOT IN ('rejected','cancelled') AND created_at >= ? GROUP BY DATE(created_at)", [$sid, array_key_first($days)]) as $r) $days[$r['d']] = (float)$r['s'];
$maxUnits = max(1, ...array_map(fn($p) => (int)$p['units'], $perf ?: [['units' => 1]]));

$dash = 'seller'; $active = 'index'; $pageTitle = 'Overview'; $useCharts = true;
$pageScript = '<script>new Chart(document.getElementById("salesChart"),{type:"line",data:{labels:' . json_encode(array_map(fn($d) => date('d M', strtotime($d)), array_keys($days))) . ',datasets:[{label:"Sales (KES)",data:' . json_encode(array_values($days)) . ',borderColor:"#194C3B",backgroundColor:"rgba(25,76,59,.08)",fill:true,tension:.35,pointRadius:0,pointHoverRadius:5,borderWidth:2.5}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false},ticks:{maxTicksLimit:7}},y:{beginAtZero:true,grid:{color:"#E8E6DE"},border:{display:false}}}}});</script>';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><h1><?= e($shop['name']) ?></h1><span class="text-muted small">Welcome back, <?= e(explode(' ', $u['full_name'])[0]) ?></span></div>
  <div class="d-flex gap-2"><a class="btn btn-ghost btn-sm" href="<?= url('shop.php?slug=' . urlencode($shop['slug'])) ?>" target="_blank">View public shop</a><a class="btn btn-brand btn-sm" href="<?= url('seller/product_form.php') ?>"><i class="fa-solid fa-plus me-1"></i>Add product</a></div></div>
<?php if ($prod['pending']): ?><div class="alert alert-info"><i class="fa-solid fa-hourglass-half me-2"></i><?= (int)$prod['pending'] ?> product(s) are waiting for administrator approval before they appear in the store.</div><?php endif; ?>
<div class="stat-grid">
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-box-open"></i></div><div class="stat__label">Total products</div><div class="stat__value"><?= (int)$prod['total'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-receipt"></i></div><div class="stat__label">Total orders</div><div class="stat__value"><?= (int)$st['total'] ?></div></div>
  <div class="stat stat--accent"><div class="stat__icon"><i class="fa-solid fa-clock"></i></div><div class="stat__label">Pending orders</div><div class="stat__value"><?= (int)$st['pending'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-circle-check"></i></div><div class="stat__label">Completed</div><div class="stat__value"><?= (int)$st['done'] ?></div></div>
  <div class="stat stat--accent"><div class="stat__icon"><i class="fa-solid fa-coins"></i></div><div class="stat__label">Total sales</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($st['sales']) ?></div></div>
</div>
<div class="row g-4 mb-4">
  <div class="col-xl-8"><div class="dash-card"><h3>Sales — last 14 days</h3><div class="chart-box"><canvas id="salesChart"></canvas></div></div></div>
  <div class="col-xl-4"><div class="dash-card"><h3>Product performance</h3>
    <?php if ($perf): foreach ($perf as $p): ?><div class="mb-3"><div class="d-flex justify-content-between small"><span class="text-truncate me-2"><?= e($p['name']) ?></span><strong><?= (int)$p['units'] ?> sold</strong></div><div class="mini-bar mt-1"><span style="width:<?= round($p['units'] / $maxUnits * 100) ?>%"></span></div></div>
    <?php endforeach; else: echo '<p class="text-muted small">Add products to see performance.</p>'; endif; ?></div></div>
</div>
<div class="dash-card"><h3>Recent orders <a href="<?= url('seller/orders.php') ?>">View all</a></h3>
  <?php if ($recent): ?><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($recent as $o): ?><tr><td class="fw-medium"><?= e($o['order_number']) ?></td><td><?= e($o['customer_name']) ?></td><td><?= dt($o['created_at'], 'd M, H:i') ?></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td><td class="text-end"><a class="btn btn-ghost btn-sm" href="<?= url('seller/order.php?id=' . (int)$o['id']) ?>">Manage</a></td></tr><?php endforeach; ?></tbody></table></div>
  <?php else: echo empty_state('fa-receipt', 'No orders yet', 'Orders for your products will appear here.'); endif; ?></div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
