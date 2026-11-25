<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

$s = [
  'customers' => (int)val("SELECT COUNT(*) FROM users WHERE role='customer'"),
  'sellers' => (int)val("SELECT COUNT(*) FROM seller_shops"),
  'apps' => (int)val("SELECT COUNT(*) FROM seller_applications WHERE status='pending'"),
  'approved' => (int)val("SELECT COUNT(*) FROM seller_shops WHERE status='active'"),
  'products' => (int)val('SELECT COUNT(*) FROM products'),
  'pending_products' => (int)val("SELECT COUNT(*) FROM products WHERE status='pending'"),
  'orders' => (int)val('SELECT COUNT(*) FROM orders'),
  'revenue' => (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='confirmed'"),
];
$days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['o' => 0, 's' => 0];
foreach (rows("SELECT DATE(created_at) d, COUNT(*) n, SUM(total) s FROM orders WHERE status <> 'cancelled' AND created_at >= ? GROUP BY DATE(created_at)", [array_key_first($days)]) as $r) $days[$r['d']] = ['o' => (int)$r['n'], 's' => (float)$r['s']];
$byStatus = rows('SELECT status, COUNT(*) n FROM orders GROUP BY status');
$recentOrders = rows('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6');
$recentUsers = rows("SELECT * FROM users WHERE role <> 'admin' ORDER BY created_at DESC LIMIT 6");
$recentPay = rows('SELECT p.*, o.order_number FROM payments p JOIN orders o ON o.id = p.order_id ORDER BY p.created_at DESC LIMIT 6');

$dash = 'admin'; $active = 'index'; $pageTitle = 'Overview'; $useCharts = true;
$pageScript = '<script>
new Chart(document.getElementById("salesChart"),{type:"bar",data:{labels:' . json_encode(array_map(fn($d) => date('d M', strtotime($d)), array_keys($days))) . ',datasets:[{label:"Order value (KES)",data:' . json_encode(array_column($days, 's')) . ',backgroundColor:"#194C3B",borderRadius:6,maxBarThickness:22}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false},ticks:{maxTicksLimit:7}},y:{beginAtZero:true,grid:{color:"#E8E6DE"},border:{display:false}}}}});
new Chart(document.getElementById("statusChart"),{type:"doughnut",data:{labels:' . json_encode(array_map(fn($r) => ucfirst($r['status']), $byStatus)) . ',datasets:[{data:' . json_encode(array_map(fn($r) => (int)$r['n'], $byStatus)) . ',backgroundColor:["#D49A3E","#194C3B","#C47755","#27845B","#73786F"],borderWidth:0}]},options:{maintainAspectRatio:false,cutout:"68%",plugins:{legend:{position:"bottom",labels:{usePointStyle:true,boxWidth:8}}}}});
</script>';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Marketplace overview</h1><span class="text-muted small"><?= date('l, d F Y') ?></span></div>
<div class="stat-grid">
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-users"></i></div><div class="stat__label">Customers</div><div class="stat__value"><?= $s['customers'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-store"></i></div><div class="stat__label">Sellers (<?= $s['approved'] ?> active)</div><div class="stat__value"><?= $s['sellers'] ?></div></div>
  <a class="stat stat--accent text-decoration-none text-dark" href="<?= url('admin/applications.php?status=pending') ?>"><div class="stat__icon"><i class="fa-solid fa-user-plus"></i></div><div class="stat__label">Pending applications</div><div class="stat__value"><?= $s['apps'] ?></div></a>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-box-open"></i></div><div class="stat__label">Products</div><div class="stat__value"><?= $s['products'] ?></div></div>
  <a class="stat stat--accent text-decoration-none text-dark" href="<?= url('admin/products.php?status=pending') ?>"><div class="stat__icon"><i class="fa-solid fa-hourglass-half"></i></div><div class="stat__label">Pending products</div><div class="stat__value"><?= $s['pending_products'] ?></div></a>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-receipt"></i></div><div class="stat__label">Orders</div><div class="stat__value"><?= $s['orders'] ?></div></div>
  <div class="stat"><div class="stat__icon"><i class="fa-solid fa-coins"></i></div><div class="stat__label">Revenue recorded</div><div class="stat__value" style="font-size:var(--fs-xl)"><?= money($s['revenue']) ?></div></div>
</div>
<div class="row g-4 mb-4">
  <div class="col-xl-8"><div class="dash-card"><h3>Order value — last 14 days</h3><div class="chart-box"><canvas id="salesChart"></canvas></div></div></div>
  <div class="col-xl-4"><div class="dash-card"><h3>Orders by status</h3><div class="chart-box"><?php if ($byStatus): ?><canvas id="statusChart"></canvas><?php else: ?><p class="text-muted small">No orders yet.</p><?php endif; ?></div></div></div>
</div>
<div class="row g-4">
  <div class="col-xl-6"><div class="dash-card"><h3>Recent orders <a href="<?= url('admin/orders.php') ?>">View all</a></h3>
    <?php if ($recentOrders): ?><div class="table-responsive"><table class="table"><tbody><?php foreach ($recentOrders as $o): ?><tr><td><a class="fw-medium" href="<?= url('admin/order.php?id=' . (int)$o['id']) ?>"><?= e($o['order_number']) ?></a><div class="small text-muted"><?= e($o['customer_name']) ?></div></td><td><?= money($o['total']) ?></td><td><?= status_badge($o['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: echo '<p class="text-muted small mb-0">No orders yet.</p>'; endif; ?></div></div>
  <div class="col-xl-6"><div class="dash-card"><h3>Recent registrations</h3>
    <?php if ($recentUsers): ?><div class="table-responsive"><table class="table"><tbody><?php foreach ($recentUsers as $r): ?><tr><td><div class="fw-medium"><?= e($r['full_name']) ?></div><div class="small text-muted"><?= e($r['email']) ?></div></td><td><?= e(ucfirst($r['role'])) ?></td><td class="text-muted small"><?= dt($r['created_at'], 'd M') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
  <div class="col-12"><div class="dash-card"><h3>Recent transactions <a href="<?= url('admin/payments.php') ?>">Payments</a></h3>
    <?php if ($recentPay): ?><div class="table-responsive"><table class="table"><thead><tr><th>Order</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach ($recentPay as $p): ?><tr><td><?= e($p['order_number']) ?></td><td><?= $p['method'] === 'mpesa' ? 'M-Pesa' : 'COD' ?></td><td><?= e($p['reference'] ?: '—') ?></td><td><?= money($p['amount']) ?></td><td><?= status_badge($p['status']) ?></td><td class="text-muted small"><?= dt($p['created_at'], 'd M, H:i') ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: echo '<p class="text-muted small mb-0">No transactions yet.</p>'; endif; ?></div></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
