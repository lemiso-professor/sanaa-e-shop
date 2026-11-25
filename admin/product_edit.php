<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$id = (int)get('id', post('id'));
$p = row('SELECT p.*, s.name AS shop_name FROM products p JOIN seller_shops s ON s.id = p.shop_id WHERE p.id = ?', [$id]);
if (!$p) abort(404, 'Product not found.');
$cats = rows('SELECT id, name FROM categories ORDER BY id'); $errors = [];
if (is_post()) {
    $d = ['name' => post('name'), 'category_id' => (int)post('category_id'), 'price' => post('price'), 'stock' => post('stock'), 'description' => post('description'), 'is_available' => post('is_available') === '1' ? 1 : 0];
    if (strlen($d['name']) < 3) $errors['name'] = 'Name is too short.';
    if (!in_array($d['category_id'], array_map('intval', array_column($cats, 'id')), true)) $errors['category_id'] = 'Choose a category.';
    if (!is_numeric($d['price']) || $d['price'] <= 0) $errors['price'] = 'Invalid price.';
    if (!ctype_digit((string)$d['stock'])) $errors['stock'] = 'Invalid stock.';
    if (strlen($d['description']) < 10) $errors['description'] = 'Description is too short.';
    if (!$errors) {
        q('UPDATE products SET name=?, category_id=?, price=?, stock=?, description=?, is_available=? WHERE id=?', [$d['name'], $d['category_id'], $d['price'], (int)$d['stock'], $d['description'], $d['is_available'], $id]);
        flash('success', 'Product updated.'); redirect('admin/products.php');
    }
    $p = array_merge($p, $d);
}
$dash = 'admin'; $active = 'products'; $pageTitle = 'Edit product';
include __DIR__ . '/../includes/dash_header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-actions"><div><a class="small" href="<?= url('admin/products.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Products</a><h1 class="mt-1">Edit product</h1><span class="text-muted small">Seller: <?= e($p['shop_name']) ?> · <?= status_badge($p['status']) ?></span></div></div>
<form method="post" class="card-form" style="max-width:820px" novalidate><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="row g-3">
  <div class="col-12"><label class="form-label">Name</label><input class="form-control<?= $inv('name') ?>" name="name" value="<?= e($p['name']) ?>"><?= field_error($errors, 'name') ?></div>
  <div class="col-md-6"><label class="form-label">Category</label><select class="form-select<?= $inv('category_id') ?>" name="category_id"><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$p['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><label class="form-label">Price (KES)</label><input class="form-control<?= $inv('price') ?>" type="number" min="1" name="price" value="<?= e($p['price']) ?>"><?= field_error($errors, 'price') ?></div>
  <div class="col-md-3"><label class="form-label">Stock</label><input class="form-control<?= $inv('stock') ?>" type="number" min="0" name="stock" value="<?= e($p['stock']) ?>"><?= field_error($errors, 'stock') ?></div>
  <div class="col-12"><label class="form-label">Description</label><textarea class="form-control<?= $inv('description') ?>" name="description" style="min-height:160px"><?= e($p['description']) ?></textarea><?= field_error($errors, 'description') ?></div>
  <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="is_available" value="1" id="av" <?= $p['is_available'] ? 'checked' : '' ?>><label class="form-check-label" for="av">Available for purchase</label></div></div>
  <div class="col-12"><button class="btn btn-brand">Save changes</button> <a class="btn btn-ghost" href="<?= url('admin/products.php') ?>">Cancel</a></div></div></form>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
