<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if (is_post()) {
    $uid = (int)post('user_id'); $act = post('action');
    $c = row("SELECT id, full_name FROM users WHERE id = ? AND role = 'customer'", [$uid]);   // admins/sellers cannot be suspended here
    if ($c && $act === 'suspend') { q("UPDATE users SET status='suspended' WHERE id = ?", [$uid]); flash('success', $c['full_name'] . ' has been suspended.'); }
    elseif ($c && $act === 'reactivate') { q("UPDATE users SET status='active' WHERE id = ?", [$uid]); flash('success', $c['full_name'] . ' has been reactivated.'); }
    redirect('admin/customers.php');
}
$q = get('q'); $where = "u.role = 'customer'"; $params = [];
if ($q !== '') { $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
$customers = rows("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders, (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'cancelled') AS spent FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT 300", $params);
$dash = 'admin'; $active = 'customers'; $pageTitle = 'Customers';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Customers</h1><form method="get" class="d-flex gap-2"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone"><button class="btn btn-brand">Search</button></form></div>
<?php if ($customers): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Customer</th><th>Phone</th><th>Joined</th><th>Orders</th><th>Spent</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($customers as $c): ?><tr><td><div class="fw-medium"><?= e($c['full_name']) ?></div><div class="small text-muted"><?= e($c['email']) ?></div></td><td><?= e($c['phone']) ?></td><td><?= dt($c['created_at'], 'd M Y') ?></td><td><?= (int)$c['orders'] ?></td><td><?= money($c['spent']) ?></td><td><?= status_badge($c['status']) ?></td>
  <td class="text-end text-nowrap"><a class="btn btn-ghost btn-sm" href="<?= url('admin/customer.php?id=' . (int)$c['id']) ?>">Profile</a>
  <?php if ($c['status'] === 'suspended'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate"><input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>"><button class="btn btn-brand btn-sm">Reactivate</button></form>
  <?php else: echo confirm_button(url('admin/customers.php'), ['action' => 'suspend', 'user_id' => $c['id']], 'Suspend', 'Suspend ' . $c['full_name'] . '? They will be logged out and unable to sign in.'); endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-users', 'No customers found', 'Registered customers will be listed here.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
