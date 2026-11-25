<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
if (is_post()) {
    $uid = (int)post('user_id'); $act = post('action');
    $seller = row("SELECT u.id, s.name FROM users u JOIN seller_shops s ON s.user_id = u.id WHERE u.id = ? AND u.role = 'seller'", [$uid]);
    if ($seller && $act === 'suspend') {
        q("UPDATE users SET status='suspended' WHERE id = ?", [$uid]); q("UPDATE seller_shops SET status='suspended' WHERE user_id = ?", [$uid]);
        flash('success', $seller['name'] . ' has been suspended. Their products are hidden from the store.');
    } elseif ($seller && $act === 'reactivate') {
        q("UPDATE users SET status='active' WHERE id = ?", [$uid]); q("UPDATE seller_shops SET status='active' WHERE user_id = ?", [$uid]);
        notify($uid, 'Shop reactivated', 'Your shop is active again.', 'seller/index.php');
        flash('success', $seller['name'] . ' has been reactivated.');
    }
    redirect('admin/sellers.php');
}
$sellers = rows("SELECT s.*, u.full_name, u.email, u.status AS user_status,
   (SELECT COUNT(*) FROM products p WHERE p.shop_id = s.id) AS products,
   (SELECT COUNT(*) FROM seller_orders so WHERE so.shop_id = s.id) AS orders,
   (SELECT COALESCE(SUM(so.subtotal),0) FROM seller_orders so WHERE so.shop_id = s.id AND so.status NOT IN ('rejected','cancelled')) AS sales
   FROM seller_shops s JOIN users u ON u.id = s.user_id ORDER BY s.created_at DESC");
$dash = 'admin'; $active = 'sellers'; $pageTitle = 'Sellers';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Sellers</h1></div>
<?php if ($sellers): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Shop</th><th>Owner</th><th>Products</th><th>Orders</th><th>Sales</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($sellers as $s): ?><tr><td><div class="d-flex align-items-center gap-2"><img class="thumb" style="border-radius:50%" src="<?= e(upload_url('shops', $s['logo'])) ?>" alt=""><div><div class="fw-medium"><?= e($s['name']) ?></div><div class="small text-muted"><?= e($s['location']) ?></div></div></div></td>
  <td><?= e($s['full_name']) ?><div class="small text-muted"><?= e($s['email']) ?></div></td><td><?= (int)$s['products'] ?></td><td><?= (int)$s['orders'] ?></td><td><?= money($s['sales']) ?></td><td><?= status_badge($s['status']) ?></td>
  <td class="text-end text-nowrap"><a class="btn btn-ghost btn-sm" href="<?= url('admin/seller.php?id=' . (int)$s['id']) ?>">Performance</a>
    <?php if ($s['status'] === 'active'): echo confirm_button(url('admin/sellers.php'), ['action' => 'suspend', 'user_id' => $s['user_id']], 'Suspend', 'Suspend ' . $s['name'] . '? Their products will be hidden and they will be logged out.');
    else: ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reactivate"><input type="hidden" name="user_id" value="<?= (int)$s['user_id'] ?>"><button class="btn btn-brand btn-sm">Reactivate</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-store', 'No sellers yet', 'Approve an application to create the first shop.', 'View applications', 'admin/applications.php'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
