<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$sid = (int)$shop['id'];
$id = (int)get('id', post('id'));
$p = null;
if ($id) { $p = row('SELECT * FROM products WHERE id = ? AND shop_id = ?', [$id, $sid]); if (!$p) abort(404, 'Product not found.'); }   // ownership enforced
$cats = rows('SELECT id, name FROM categories ORDER BY id');
$images = $id ? rows('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$id]) : [];
$errors = [];
$v = ['name' => $p['name'] ?? '', 'category_id' => $p['category_id'] ?? '', 'price' => $p['price'] ?? '', 'stock' => $p['stock'] ?? '', 'description' => $p['description'] ?? '', 'is_available' => $p['is_available'] ?? 1];

if (is_post()) {
    $v = ['name' => post('name'), 'category_id' => (int)post('category_id'), 'price' => post('price'), 'stock' => post('stock'), 'description' => post('description'), 'is_available' => post('is_available') === '1' ? 1 : 0];
    if (strlen($v['name']) < 3 || strlen($v['name']) > 160) $errors['name'] = 'Name must be 3–160 characters.';
    if (!in_array($v['category_id'], array_column($cats, 'id'), true) && !in_array($v['category_id'], array_map('intval', array_column($cats, 'id')), true)) $errors['category_id'] = 'Choose a category.';
    if (!is_numeric($v['price']) || $v['price'] <= 0 || $v['price'] > 10000000) $errors['price'] = 'Enter a valid price in KES.';
    if (!ctype_digit((string)$v['stock']) || (int)$v['stock'] > 100000) $errors['stock'] = 'Enter a whole number for stock.';
    if (strlen($v['description']) < 10) $errors['description'] = 'Please describe the product (at least 10 characters).';
    $files = normalize_files('images');
    if (count($files) + count($images) > 8) $errors['images'] = 'A product can have at most 8 images.';
    if (!$id && !$files) $errors['images'] = 'Upload at least one product photo.';
    $newNames = [];
    if (!$errors) foreach ($files as $f) { [$n, $err] = save_image($f, 'products'); if ($err) { $errors['images'] = $f['name'] . ': ' . $err; break; } $newNames[] = $n; }
    if ($errors) foreach ($newNames as $n) delete_upload('products', $n);
    else {
        $pdo = db(); $pdo->beginTransaction();
        try {
            if ($id) {
                // Changes to the listing content send an approved product back for review.
                $recheck = $p['status'] === 'approved' && ($p['name'] !== $v['name'] || $p['description'] !== $v['description'] || (int)$p['category_id'] !== $v['category_id'] || $newNames);
                $status = $p['status'] === 'rejected' ? 'pending' : ($recheck ? 'pending' : $p['status']);
                q('UPDATE products SET name=?, category_id=?, price=?, stock=?, description=?, is_available=?, status=?, rejection_reason=NULL WHERE id=? AND shop_id=?',
                  [$v['name'], $v['category_id'], $v['price'], (int)$v['stock'], $v['description'], $v['is_available'], $status, $id, $sid]);
                foreach ((array)($_POST['remove_img'] ?? []) as $rid) {
                    $im = row('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [(int)$rid, $id]);
                    if ($im) { q('DELETE FROM product_images WHERE id = ?', [$im['id']]); if (!val('SELECT COUNT(*) FROM product_images WHERE filename = ?', [$im['filename']])) delete_upload('products', $im['filename']); }
                }
            } else {
                q("INSERT INTO products (shop_id, category_id, name, description, price, stock, is_available, status) VALUES (?,?,?,?,?,?,?, 'pending')",
                  [$sid, $v['category_id'], $v['name'], $v['description'], $v['price'], (int)$v['stock'], $v['is_available']]);
                $id = (int)$pdo->lastInsertId();
            }
            foreach ($newNames as $n) q('INSERT INTO product_images (product_id, filename) VALUES (?,?)', [$id, $n]);
            // make sure exactly one primary image exists
            $first = val('SELECT id FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id LIMIT 1', [$id]);
            q('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?', [$first, $id]);
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); foreach ($newNames as $n) delete_upload('products', $n); throw $ex; }
        if (!$p || $status === 'pending') notify_admins('Product awaiting approval', $v['name'] . ' from ' . $shop['name'], 'admin/products.php?status=pending');
        flash('success', $p ? 'Product updated.' . ($status === 'pending' ? ' It will be re-reviewed by an administrator.' : '') : 'Product submitted for approval. It will appear in the store once approved.');
        redirect('seller/products.php');
    }
}
$dash = 'seller'; $active = 'product_form'; $pageTitle = $p ? 'Edit product' : 'Add product';
include __DIR__ . '/../includes/dash_header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-actions"><h1><?= $p ? 'Edit product' : 'Add a product' ?></h1><a class="btn btn-ghost btn-sm" href="<?= url('seller/products.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a></div>
<?php if ($p && $p['status'] === 'rejected'): ?><div class="alert alert-danger"><strong>Rejected:</strong> <?= e($p['rejection_reason'] ?: 'No reason given.') ?> Update the product and save to resubmit it.</div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="row g-4" novalidate>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="col-xl-8"><div class="card-form">
    <div class="row g-3">
      <div class="col-12"><label class="form-label">Product name</label><input class="form-control<?= $inv('name') ?>" name="name" value="<?= e($v['name']) ?>" maxlength="160" placeholder="e.g. Maasai beaded collar necklace" required><?= field_error($errors, 'name') ?></div>
      <div class="col-md-6"><label class="form-label">Category</label><select class="form-select<?= $inv('category_id') ?>" name="category_id" required><option value="">Select…</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$v['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= field_error($errors, 'category_id') ?></div>
      <div class="col-md-3"><label class="form-label">Price (KES)</label><input class="form-control<?= $inv('price') ?>" type="number" step="1" min="1" name="price" value="<?= e($v['price']) ?>" placeholder="2500" required><?= field_error($errors, 'price') ?></div>
      <div class="col-md-3"><label class="form-label">Stock</label><input class="form-control<?= $inv('stock') ?>" type="number" min="0" name="stock" value="<?= e($v['stock']) ?>" placeholder="10" required><?= field_error($errors, 'stock') ?></div>
      <div class="col-12"><label class="form-label">Description</label><textarea class="form-control<?= $inv('description') ?>" name="description" style="min-height:170px" placeholder="Materials, dimensions, how it is made, care instructions…" required><?= e($v['description']) ?></textarea><?= field_error($errors, 'description') ?></div>
    </div></div></div>
  <div class="col-xl-4">
    <div class="card-form mb-4"><h4 class="mb-3">Photos</h4>
      <?php if ($images): ?><div class="img-preview mb-3"><?php foreach ($images as $im): ?><label class="position-relative" style="cursor:pointer"><img src="<?= e(upload_url('products', $im['filename'])) ?>" alt=""><span class="d-block small text-center mt-1"><input type="checkbox" name="remove_img[]" value="<?= (int)$im['id'] ?>"> remove</span></label><?php endforeach; ?></div><?php endif; ?>
      <label class="file-drop d-block" style="cursor:pointer"><i class="fa-solid fa-cloud-arrow-up fa-lg mb-2"></i><div class="small">Click to add photos<br>JPG, PNG, WEBP · max 3 MB each</div><input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden data-preview="#imgPrev"></label>
      <div class="img-preview" id="imgPrev"></div><?= field_error($errors, 'images') ?>
      <div class="form-text mt-2">The first photo is the cover image. Square or portrait photos in natural light work best.</div></div>
    <div class="card-form"><h4 class="mb-3">Visibility</h4>
      <div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="is_available" value="1" id="avail" <?= $v['is_available'] ? 'checked' : '' ?>><label class="form-check-label" for="avail">Available for purchase</label></div>
      <p class="form-text mt-2 mb-3">New products are reviewed by an administrator before appearing in the store.</p>
      <button class="btn btn-brand w-100" type="submit"><?= $p ? 'Save changes' : 'Submit product' ?></button></div>
  </div>
</form>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
