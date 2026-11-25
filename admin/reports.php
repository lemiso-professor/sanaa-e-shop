<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$type = get('type', 'sales');
$from = get('from', date('Y-m-01')); $to = get('to', date('Y-m-d'));
if (!strtotime($from)) $from = date('Y-m-01'); if (!strtotime($to)) $to = date('Y-m-d');
$P = [$from, $to];
$cfg = [
  'sales' => ['Sales report', 'Daily order value excluding cancelled orders',
    "SELECT DATE(created_at) AS Date, COUNT(*) AS Orders, SUM(subtotal) AS Items, SUM(shipping_total) AS Shipping, SUM(total) AS Total FROM orders WHERE status <> 'cancelled' AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY Date DESC", ['Items', 'Shipping', 'Total']],
  'orders' => ['Order report', 'Every order placed in the period',
    "SELECT order_number AS `Order`, DATE(created_at) AS Date, customer_name AS Customer, county AS County, payment_method AS Method, payment_status AS Payment, status AS Status, total AS Total FROM orders WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC", ['Total']],
  'sellers' => ['Seller report', 'Sales per seller (rejected and cancelled excluded)',
    "SELECT s.name AS Shop, u.full_name AS Owner, COUNT(so.id) AS Orders, COALESCE(SUM(so.subtotal),0) AS Sales, SUM(so.status='delivered') AS Delivered, SUM(so.status IN ('rejected','cancelled')) AS Rejected FROM seller_shops s JOIN users u ON u.id = s.user_id LEFT JOIN seller_orders so ON so.shop_id = s.id AND so.status NOT IN ('rejected','cancelled') AND DATE(so.created_at) BETWEEN ? AND ? GROUP BY s.id, s.name, u.full_name ORDER BY Sales DESC", ['Sales']],
  'customers' => ['Customer report', 'Customers by spend in the period',
    "SELECT u.full_name AS Customer, u.email AS Email, DATE(u.created_at) AS Joined, COUNT(o.id) AS Orders, COALESCE(SUM(o.total),0) AS Spent FROM users u LEFT JOIN orders o ON o.user_id = u.id AND o.status <> 'cancelled' AND DATE(o.created_at) BETWEEN ? AND ? WHERE u.role = 'customer' GROUP BY u.id, u.full_name, u.email, u.created_at ORDER BY Spent DESC", ['Spent']],
  'products' => ['Product report', 'Units sold and revenue per product',
    "SELECT p.name AS Product, s.name AS Shop, c.name AS Category, p.stock AS Stock, COALESCE(SUM(oi.quantity),0) AS Sold, COALESCE(SUM(oi.line_total),0) AS Revenue FROM products p JOIN seller_shops s ON s.id = p.shop_id LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN order_items oi ON oi.product_id = p.id AND oi.seller_order_id IN (SELECT id FROM seller_orders WHERE status NOT IN ('rejected','cancelled') AND DATE(created_at) BETWEEN ? AND ?) GROUP BY p.id, p.name, s.name, c.name, p.stock ORDER BY Sold DESC, Revenue DESC", ['Revenue']],
];
if (!isset($cfg[$type])) $type = 'sales';
[$title, $desc, $sql, $moneyCols] = $cfg[$type];
$data = rows($sql, $P);

if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="sana-' . $type . '-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    if ($data) { fputcsv($out, array_keys($data[0])); foreach ($data as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r)); }
    exit;
}
$totals = []; foreach ($moneyCols as $c) $totals[$c] = array_sum(array_column($data, $c));
$dash = 'admin'; $active = 'reports'; $pageTitle = 'Reports';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Reports</h1><a class="btn btn-ghost btn-sm" href="?<?= e(http_build_query(['type' => $type, 'from' => $from, 'to' => $to, 'export' => 'csv'])) ?>"><i class="fa-solid fa-download me-1"></i>Export CSV</a></div>
<div class="chip-row mb-3"><?php foreach ($cfg as $k => $c): ?><a class="chip <?= $type === $k ? 'active' : '' ?>" href="?<?= e(http_build_query(['type' => $k, 'from' => $from, 'to' => $to])) ?>"><?= e(explode(' ', $c[0])[0]) ?></a><?php endforeach; ?></div>
<form class="row g-2 mb-4 align-items-end" method="get"><input type="hidden" name="type" value="<?= e($type) ?>"><div class="col-6 col-md-3"><label class="form-label small">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div><div class="col-6 col-md-3"><label class="form-label small">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div><div class="col-md-2 d-grid"><button class="btn btn-brand">Apply</button></div></form>
<div class="dash-card"><h3><span><?= e($title) ?> <span class="fw-normal small text-muted ms-2"><?= e($desc) ?></span></span></h3>
<?php if ($data): ?><div class="table-responsive"><table class="table"><thead><tr><?php foreach (array_keys($data[0]) as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
  <?php foreach ($data as $r): ?><tr><?php foreach ($r as $k => $v): ?><td><?= in_array($k, $moneyCols, true) ? money($v) : e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if ($totals): ?><tr style="font-weight:600;background:var(--surface)"><td colspan="<?= count($data[0]) - count($totals) ?>">Total (<?= count($data) ?> rows)</td><?php foreach ($totals as $t): ?><td><?= money($t) ?></td><?php endforeach; ?></tr><?php endif; ?></tbody></table></div>
<?php else: echo empty_state('fa-file-lines', 'No data for this period', 'Try a wider date range.'); endif; ?></div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
