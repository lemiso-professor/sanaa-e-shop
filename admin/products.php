<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
if (is_post()) {
    $pid = (int)post('id'); $act = post('action');
    $p = row('SELECT p.*, s.user_id AS seller_user FROM products p JOIN seller_shops s ON s.id = p.shop_id WHERE p.id = ?', [$pid]);
    if ($p) {
        if ($act === 'approve') { q("UPDATE products SET status='approved', rejection_reason=NULL WHERE id=?", [$pid]); notify((int)$p['seller_user'], 'Product approved', '“' . $p['name'] . '” is now live in the store.', 'seller/products.php'); flash('success', 'Product approved and published.'); }
        elseif ($act === 'reject') {
            $reason = mb_substr(post('reason'), 0, 255);
            if ($reason === '') flash('error', 'Please provide a reason for rejecting.');
            else { q("UPDATE products SET status='rejected', is_featured=0, rejection_reason=? WHERE id=?", [$reason, $pid]); notify((int)$p['seller_user'], 'Product rejected', '“' . $p['name'] . '”: ' . $reason, 'seller/product_form.php?id=' . $pid); flash('success', 'Product rejected.'); }
        }
        elseif ($act === 'feature') { if ($p['status'] !== 'approved') flash('error', 'Only approved products can be featured.'); else { q('UPDATE products SET is_featured = 1 - is_featured WHERE id = ?', [$pid]); flash('success', 'Homepage feature updated.'); } }
        elseif ($act === 'delete') {
            foreach (rows('SELECT filename FROM product_images WHERE product_id = ?', [$pid]) as $im) if (!val('SELECT COUNT(*) FROM product_images WHERE filename = ? AND product_id <> ?', [$im['filename'], $pid])) delete_upload('products', $im['filename']);
            q('DELETE FROM products WHERE id = ?', [$pid]); notify((int)$p['seller_user'], 'Product removed', '“' . $p['name'] . '” was removed by an administrator.', 'seller/products.php'); flash('success', 'Product removed.');
        }
    }
    redirect('admin/products.php' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}
$f = get('status'); $q = get('q'); $cat = (int)get('cat');
$where = ['1=1']; $params = [];
if (in_array($f, ['pending', 'approved', 'rejected'], true)) { $where[] = 'p.status = ?'; $params[] = $f; }
if ($q !== '') { $where[] = '(p.name LIKE ? OR s.name LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat) { $where[] = 'p.category_id = ?'; $params[] = $cat; }
$products = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY (p.status = \'pending\') DESC, p.created_at DESC LIMIT 200', $params);
$cats = rows('SELECT id, name FROM categories ORDER BY id');
$dash = 'admin'; $active = 'products'; $pageTitle = 'Products';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Product moderation</h1></div>
<form class="row g-2 mb-3" method="get"><div class="col-md-4"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search product or shop"></div>
  <div class="col-md-3"><select class="form-select" name="cat"><option value="">All categories</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">Any status</option><?php foreach (['pending', 'approved', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $f === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2 d-grid"><button class="btn btn-brand">Filter</button></div></form>
<?php if ($products): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Product</th><th>Shop</th><th>Price</th><th>Stock</th><th>Status</th><th>Featured</th><th></th></tr></thead><tbody>
<?php foreach ($products as $p): ?><tr>
  <td><div class="d-flex align-items-center gap-3"><img class="thumb" src="<?= e(upload_url('products', $p['image'])) ?>" alt=""><div><a class="fw-medium text-dark" href="<?= url('product.php?id=' . (int)$p['id']) ?>" target="_blank"><?= e($p['name']) ?></a><div class="small text-muted"><?= e($p['category_name']) ?></div></div></div></td>
  <td><?= e($p['shop_name']) ?></td><td><?= money($p['price']) ?></td><td><?= (int)$p['stock'] ?></td><td><?= status_badge($p['status']) ?></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="feature"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="icon-btn" style="background:var(--surface)" title="Toggle homepage feature"><i class="<?= $p['is_featured'] ? 'fa-solid text-terracotta' : 'fa-regular' ?> fa-star"></i></button></form></td>
  <td class="text-end text-nowrap">
    <?php if ($p['status'] !== 'approved'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-brand btn-sm">Approve</button></form><?php endif; ?>
    <button class="btn btn-ghost btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#rej<?= (int)$p['id'] ?>">Reject</button>
    <a class="btn btn-ghost btn-sm" href="<?= url('admin/product_edit.php?id=' . (int)$p['id']) ?>">Edit</a>
    <?= confirm_button(url('admin/products.php'), ['action' => 'delete', 'id' => $p['id']], 'Remove', 'Permanently remove “' . $p['name'] . '”?') ?></td></tr>
  <tr class="collapse" id="rej<?= (int)$p['id'] ?>"><td colspan="7" style="background:var(--surface)"><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input class="form-control" name="reason" maxlength="255" placeholder="Reason shown to the seller" required><button class="btn btn-outline-danger">Reject product</button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-box-open', 'No products match', 'Try changing the filters.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
