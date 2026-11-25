<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$sid = (int)$shop['id'];

if (is_post()) {
    $pid = (int)post('id');
    $p = row('SELECT * FROM products WHERE id = ? AND shop_id = ?', [$pid, $sid]);        // sellers can only touch their own products
    if (!$p) { flash('error', 'Product not found.'); redirect('seller/products.php'); }
    if (post('action') === 'toggle') {
        q('UPDATE products SET is_available = 1 - is_available WHERE id = ? AND shop_id = ?', [$pid, $sid]);
        flash('success', 'Availability updated.');
    } elseif (post('action') === 'delete') {
        foreach (rows('SELECT filename FROM product_images WHERE product_id = ?', [$pid]) as $im) {
            if (!val('SELECT COUNT(*) FROM product_images WHERE filename = ? AND product_id <> ?', [$im['filename'], $pid])) delete_upload('products', $im['filename']);
        }
        q('DELETE FROM products WHERE id = ? AND shop_id = ?', [$pid, $sid]);
        flash('success', 'Product deleted.');
    }
    redirect('seller/products.php');
}
$f = get('status');
$where = 'p.shop_id = ?'; $params = [$sid];
if (in_array($f, ['pending', 'approved', 'rejected'], true)) { $where .= ' AND p.status = ?'; $params[] = $f; }
$products = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . " WHERE $where ORDER BY p.created_at DESC", $params);
$dash = 'seller'; $active = 'products'; $pageTitle = 'My products';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>My products</h1><a class="btn btn-brand btn-sm" href="<?= url('seller/product_form.php') ?>"><i class="fa-solid fa-plus me-1"></i>Add product</a></div>
<div class="chip-row mb-3"><?php foreach ([''=>'All','pending'=>'Pending approval','approved'=>'Approved','rejected'=>'Rejected'] as $k => $l): ?><a class="chip <?= $f === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<?php if ($products): ?><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Approval</th><th>Listed</th><th></th></tr></thead><tbody>
<?php foreach ($products as $p): ?><tr>
  <td><div class="d-flex align-items-center gap-3"><img class="thumb" src="<?= e(upload_url('products', $p['image'])) ?>" alt=""><div><div class="fw-medium"><?= e($p['name']) ?></div><?php if ($p['status'] === 'rejected' && $p['rejection_reason']): ?><div class="small text-danger">Reason: <?= e($p['rejection_reason']) ?></div><?php endif; ?></div></div></td>
  <td><?= e($p['category_name'] ?? '—') ?></td><td><?= money($p['price']) ?></td><td><?= (int)$p['stock'] ?><?= $p['stock'] <= 3 ? ' <i class="fa-solid fa-triangle-exclamation text-terracotta" title="Low stock"></i>' : '' ?></td><td><?= status_badge($p['status']) ?></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm <?= $p['is_available'] ? 'btn-outline-brand' : 'btn-ghost' ?>"><?= $p['is_available'] ? 'Available' : 'Hidden' ?></button></form></td>
  <td class="text-end text-nowrap"><a class="btn btn-ghost btn-sm" href="<?= url('seller/product_form.php?id=' . (int)$p['id']) ?>">Edit</a> <?= confirm_button(url('seller/products.php'), ['action' => 'delete', 'id' => $p['id']], 'Delete', 'Delete “' . $p['name'] . '” permanently?') ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php else: echo empty_state('fa-box-open', 'No products here yet', 'Add your first product — it will go live once approved.', 'Add product', 'seller/product_form.php'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
