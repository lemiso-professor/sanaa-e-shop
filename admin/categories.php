<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$errors = []; $edit = null;
if (is_post()) {
    $act = post('action'); $cid = (int)post('id');
    if ($act === 'delete') {
        $n = (int)val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$cid]);
        q('DELETE FROM categories WHERE id = ?', [$cid]);
        flash('success', 'Category deleted.' . ($n ? " $n product(s) are now uncategorised and should be re-assigned." : '')); redirect('admin/categories.php');
    }
    if ($act === 'save') {
        $name = post('name'); $desc = mb_substr(post('description'), 0, 255);
        if (strlen($name) < 2 || strlen($name) > 100) $errors['name'] = 'Name must be 2–100 characters.';
        elseif (val('SELECT id FROM categories WHERE name = ? AND id <> ?', [$name, $cid])) $errors['name'] = 'A category with this name already exists.';
        $img = null;
        if (!$errors && ($f = normalize_files('image')[0] ?? null)) { [$img, $err] = save_image($f, 'products'); if ($err) $errors['image'] = $err; }
        if (!$errors) {
            if ($cid) {
                $old = val('SELECT image FROM categories WHERE id = ?', [$cid]);
                q('UPDATE categories SET name=?, slug=?, description=?, image=COALESCE(?, image) WHERE id=?', [$name, unique_slug('categories', $name, $cid), $desc, $img, $cid]);
                if ($img) delete_upload('products', $old);
            } else q('INSERT INTO categories (name, slug, description, image) VALUES (?,?,?,?)', [$name, unique_slug('categories', $name), $desc, $img]);
            flash('success', 'Category saved.'); redirect('admin/categories.php');
        }
        $edit = ['id' => $cid, 'name' => $name, 'description' => $desc];
    }
}
if (!$edit && ($eid = (int)get('edit'))) $edit = row('SELECT * FROM categories WHERE id = ?', [$eid]);
$cats = rows('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS n FROM categories c ORDER BY c.id');
$dash = 'admin'; $active = 'categories'; $pageTitle = 'Categories';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Categories</h1></div>
<div class="row g-4">
  <div class="col-xl-7"><div class="table-wrap"><div class="table-responsive"><table class="table"><thead><tr><th>Category</th><th>Slug</th><th>Products</th><th></th></tr></thead><tbody>
    <?php foreach ($cats as $c): ?><tr><td><div class="d-flex align-items-center gap-3"><img class="thumb" src="<?= e(upload_url('products', $c['image'])) ?>" alt=""><div><div class="fw-medium"><?= e($c['name']) ?></div><div class="small text-muted"><?= e($c['description']) ?></div></div></div></td><td class="text-muted small"><?= e($c['slug']) ?></td><td><?= (int)$c['n'] ?></td>
      <td class="text-end text-nowrap"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$c['id'] ?>">Edit</a> <?= confirm_button(url('admin/categories.php'), ['action' => 'delete', 'id' => $c['id']], 'Delete', 'Delete “' . $c['name'] . '”? Its products will become uncategorised.') ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-xl-5"><form method="post" enctype="multipart/form-data" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h3 class="mb-3"><?= $edit ? 'Edit category' : 'Add category' ?></h3>
    <div class="mb-3"><label class="form-label">Name</label><input class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" name="name" value="<?= e($edit['name'] ?? '') ?>"><?= field_error($errors, 'name') ?></div>
    <div class="mb-3"><label class="form-label">Description</label><input class="form-control" name="description" value="<?= e($edit['description'] ?? '') ?>" maxlength="255"></div>
    <div class="mb-3"><label class="form-label">Tile image <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" type="file" name="image" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'image') ?></div>
    <button class="btn btn-brand">Save category</button> <?php if ($edit): ?><a class="btn btn-ghost" href="<?= url('admin/categories.php') ?>">Cancel</a><?php endif; ?></form></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
