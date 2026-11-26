<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
$errors = [];
if (is_post()) {
    $act = post('act'); $id = (int)post('id');
    $name = mb_substr(post('name'), 0, 80); $desc = mb_substr(post('description'), 0, 255); $eta = mb_substr(post('eta'), 0, 60); $fee = post('fee');
    if ($act === 'delete') {
        q('DELETE FROM delivery_options WHERE id = ?', [$id]); flash('success', 'Delivery option removed.');
    } elseif ($act === 'toggle') {
        q('UPDATE delivery_options SET is_active = 1 - is_active WHERE id = ?', [$id]); flash('success', 'Updated.');
    } elseif ($act === 'save' || $act === 'add') {
        if (strlen($name) < 2) $errors[] = 'Enter a name.';
        if (!is_numeric($fee) || $fee < 0 || $fee > 1000000) $errors[] = 'Enter a valid fee.';
        if ($act === 'add' && val('SELECT id FROM delivery_options WHERE name = ?', [$name])) $errors[] = 'A delivery option with that name already exists.';
        if (!$errors) {
            if ($act === 'add') q('INSERT INTO delivery_options (name, description, fee, eta, sort_order) VALUES (?,?,?,?,?)', [$name, $desc, $fee, $eta, (int)val('SELECT COALESCE(MAX(sort_order),0)+1 FROM delivery_options')]);
            else q('UPDATE delivery_options SET name = ?, description = ?, fee = ?, eta = ? WHERE id = ?', [$name, $desc, $fee, $eta, $id]);
            flash('success', 'Delivery option saved.'); redirect('admin/delivery.php');
        }
        foreach ($errors as $er) flash('error', $er);
        redirect('admin/delivery.php');
    }
    redirect('admin/delivery.php');
}
$opts = courier_options(false);
$dash = 'admin'; $active = 'delivery'; $pageTitle = 'Delivery options';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Delivery options</h1></div>
<p class="text-muted">Courier companies customers can choose at checkout. The fee is charged <strong>per seller parcel</strong>. The rates below are examples: set the real rates you have agreed with each company.</p>
<div class="row g-3 mb-4">
<?php foreach ($opts as $o): ?>
  <div class="col-lg-6"><form method="post" class="dash-card h-100"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
    <div class="row g-2">
      <div class="col-sm-8"><label class="form-label small">Name</label><input class="form-control" name="name" value="<?= e($o['name']) ?>" maxlength="80" required></div>
      <div class="col-sm-4"><label class="form-label small">Fee (KES)</label><input class="form-control" name="fee" value="<?= e((string)(int)$o['fee']) ?>" inputmode="numeric" required></div>
      <div class="col-sm-8"><label class="form-label small">Description</label><input class="form-control" name="description" value="<?= e($o['description']) ?>" maxlength="255"></div>
      <div class="col-sm-4"><label class="form-label small">Delivery time</label><input class="form-control" name="eta" value="<?= e($o['eta']) ?>" maxlength="60" placeholder="2-3 days"></div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
      <button class="btn btn-brand btn-sm" name="act" value="save">Save</button>
      <button class="btn btn-ghost btn-sm" name="act" value="toggle"><?= $o['is_active'] ? 'Hide from checkout' : 'Show at checkout' ?></button>
      <?= $o['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Hidden</span>' ?>
      <button class="btn btn-outline-danger btn-sm ms-auto" name="act" value="delete" onclick="return confirm('Remove this delivery option?')"><i class="fa-solid fa-trash"></i></button>
    </div>
  </form></div>
<?php endforeach; ?>
</div>
<form method="post" class="dash-card"><?= csrf_field() ?><input type="hidden" name="act" value="add"><h3 class="mb-3">Add a courier company</h3>
  <div class="row g-2">
    <div class="col-md-3"><input class="form-control" name="name" placeholder="Name, e.g. FedEx" maxlength="80" required></div>
    <div class="col-md-2"><input class="form-control" name="fee" placeholder="Fee (KES)" inputmode="numeric" required></div>
    <div class="col-md-3"><input class="form-control" name="description" placeholder="Description" maxlength="255"></div>
    <div class="col-md-2"><input class="form-control" name="eta" placeholder="2-3 days" maxlength="60"></div>
    <div class="col-md-2 d-grid"><button class="btn btn-brand">Add</button></div>
  </div>
</form>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
