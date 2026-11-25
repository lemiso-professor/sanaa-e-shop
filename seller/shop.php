<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$u, $shop] = require_seller();
$errors = [];
if (is_post()) {
    $d = ['name' => post('name'), 'description' => post('description'), 'location' => post('location'), 'phone' => post('phone'), 'email' => strtolower(post('email'))];
    if (strlen($d['name']) < 2 || strlen($d['name']) > 120) $errors['name'] = 'Shop name must be 2–120 characters.';
    if (strlen($d['description']) < 10) $errors['description'] = 'Please write a short shop description.';
    if ($d['phone'] !== '' && !validate_phone($d['phone'])) $errors['phone'] = 'Invalid phone number.';
    if ($d['email'] !== '' && !validate_email($d['email'])) $errors['email'] = 'Invalid email.';
    $logo = $shop['logo']; $banner = $shop['banner']; $new = [];
    foreach (['logo' => 'logo', 'banner' => 'banner'] as $field => $_) {
        $f = normalize_files($field)[0] ?? null;
        if (!$f || $errors) continue;
        [$n, $err] = save_image($f, 'shops');
        if ($err) { $errors[$field] = $err; continue; }
        $new[$field] = $n;
    }
    if ($errors) foreach ($new as $n) delete_upload('shops', $n);
    else {
        if (isset($new['logo']))   { delete_upload('shops', $shop['logo']);   $logo = $new['logo']; }
        if (isset($new['banner'])) { delete_upload('shops', $shop['banner']); $banner = $new['banner']; }
        $slug = $d['name'] !== $shop['name'] ? unique_slug('seller_shops', $d['name'], (int)$shop['id']) : $shop['slug'];
        q('UPDATE seller_shops SET name=?, slug=?, description=?, location=?, phone=?, email=?, logo=?, banner=? WHERE id=? AND user_id=?',
          [$d['name'], $slug, $d['description'], $d['location'], $d['phone'] ?: null, $d['email'] ?: null, $logo, $banner, $shop['id'], $u['id']]);
        flash('success', 'Shop settings saved.'); redirect('seller/shop.php');
    }
    $shop = array_merge($shop, $d);
}
$dash = 'seller'; $active = 'shop'; $pageTitle = 'Shop settings';
include __DIR__ . '/../includes/dash_header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-actions"><h1>Shop settings</h1><a class="btn btn-ghost btn-sm" href="<?= url('shop.php?slug=' . urlencode($shop['slug'])) ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i>View public shop</a></div>
<form method="post" enctype="multipart/form-data" class="row g-4" novalidate><?= csrf_field() ?>
  <div class="col-xl-8"><div class="card-form"><div class="row g-3">
    <div class="col-12"><label class="form-label">Shop name</label><input class="form-control<?= $inv('name') ?>" name="name" value="<?= e($shop['name']) ?>"><?= field_error($errors, 'name') ?></div>
    <div class="col-12"><label class="form-label">About your shop</label><textarea class="form-control<?= $inv('description') ?>" name="description" style="min-height:140px"><?= e($shop['description']) ?></textarea><?= field_error($errors, 'description') ?></div>
    <div class="col-md-4"><label class="form-label">Location</label><input class="form-control" name="location" value="<?= e($shop['location']) ?>" placeholder="Town, County"></div>
    <div class="col-md-4"><label class="form-label">Contact phone</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= e($shop['phone']) ?>"><?= field_error($errors, 'phone') ?></div>
    <div class="col-md-4"><label class="form-label">Contact email</label><input class="form-control<?= $inv('email') ?>" name="email" value="<?= e($shop['email']) ?>"><?= field_error($errors, 'email') ?></div>
  </div></div></div>
  <div class="col-xl-4"><div class="card-form">
    <label class="form-label">Shop logo</label><div class="d-flex align-items-center gap-3 mb-3"><img class="thumb" style="width:64px;height:64px;border-radius:50%" src="<?= e(upload_url('shops', $shop['logo'])) ?>" alt=""><input class="form-control" type="file" name="logo" accept="image/jpeg,image/png,image/webp"></div><?= field_error($errors, 'logo') ?>
    <label class="form-label">Shop banner</label><div class="rounded mb-2" style="height:90px;background:var(--surface) center/cover url('<?= e($shop['banner'] ? upload_url('shops', $shop['banner']) : '') ?>')"></div><input class="form-control" type="file" name="banner" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'banner') ?>
    <div class="form-text mt-2">Wide images (about 1600×400) work best for the banner.</div>
    <button class="btn btn-brand w-100 mt-4">Save settings</button></div></div>
</form>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
