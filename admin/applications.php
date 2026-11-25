<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$f = get('status');
$where = '1=1'; $params = [];
if (in_array($f, ['pending', 'approved', 'rejected'], true)) { $where = 'a.status = ?'; $params[] = $f; }
$apps = rows("SELECT a.*, u.status AS user_status FROM seller_applications a JOIN users u ON u.id = a.user_id WHERE $where ORDER BY (a.status='pending') DESC, a.created_at DESC", $params);
$dash = 'admin'; $active = 'applications'; $pageTitle = 'Seller applications';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Seller applications</h1></div>
<div class="chip-row mb-3"><?php foreach ([''=>'All','pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected'] as $k => $l): ?><a class="chip <?= $f === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<?php if ($apps): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Applicant</th><th>Brand</th><th>Type</th><th>County</th><th>Submitted</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($apps as $a): ?><tr><td><div class="fw-medium"><?= e($a['full_name']) ?></div><div class="small text-muted"><?= e($a['email']) ?></div></td><td><?= e($a['brand_name']) ?></td><td><?= e(creative_types()[$a['creative_type']] ?? '') ?></td><td><?= e($a['county']) ?></td><td><?= dt($a['created_at'], 'd M Y') ?></td><td><?= status_badge($a['status']) ?></td>
  <td class="text-end"><a class="btn btn-<?= $a['status'] === 'pending' ? 'brand' : 'ghost' ?> btn-sm" href="<?= url('admin/application.php?id=' . (int)$a['id']) ?>"><?= $a['status'] === 'pending' ? 'Review' : 'View' ?></a></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-user-plus', 'No applications', 'New seller applications will appear here.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
