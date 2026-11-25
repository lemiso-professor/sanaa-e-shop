<?php
require_once __DIR__ . '/includes/bootstrap.php';
$navActive = 'sell'; $pageTitle = 'Become a seller';
$u = current_user();
if ($u && $u['role'] === 'seller') redirect('seller/index.php');
$errors = []; $v = ['full_name' => '', 'email' => '', 'phone' => '', 'county' => '', 'creative_type' => '', 'brand_name' => '', 'description' => '', 'motivation' => ''];

if (!$u && is_post()) {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $v['email'] = strtolower($v['email']);
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (strlen($v['full_name']) < 2) $errors['full_name'] = 'Please enter your full name.';
    if (!validate_email($v['email'])) $errors['email'] = 'Enter a valid email address.';
    elseif (val('SELECT id FROM users WHERE email = ?', [$v['email']])) $errors['email'] = 'This email is already registered. Please use a different one.';
    if (!validate_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (!in_array($v['county'], kenya_counties(), true)) $errors['county'] = 'Select your county.';
    if (!isset(creative_types()[$v['creative_type']])) $errors['creative_type'] = 'Select your type of creative work.';
    if (strlen($v['brand_name']) < 2) $errors['brand_name'] = 'Enter your business or brand name.';
    if (strlen($v['description']) < 20) $errors['description'] = 'Please describe your work (at least 20 characters).';
    if (strlen($v['motivation']) < 10) $errors['motivation'] = 'Tell us why you want to sell here.';
    if ($e = strong_password($pw)) $errors['password'] = $e;
    if ($pw !== $pw2) $errors['password2'] = 'Passwords do not match.';
    $files = normalize_files('portfolio');
    if (count($files) > 6) $errors['portfolio'] = 'Upload at most 6 images.';
    $saved = [];
    if (!$errors) {
        foreach ($files as $f) { [$name, $err] = save_image($f, 'applications'); if ($err) { $errors['portfolio'] = $f['name'] . ': ' . $err; break; } $saved[] = $name; }
        if ($errors) foreach ($saved as $s) delete_upload('applications', $s);
    }
    if (!$errors) {
        $pdo = db(); $pdo->beginTransaction();
        try {
            q('INSERT INTO users (role, status, full_name, email, phone, password_hash) VALUES (?,?,?,?,?,?)', ['seller', 'pending', $v['full_name'], $v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            q('INSERT INTO seller_applications (user_id, full_name, email, phone, county, creative_type, brand_name, description, motivation, portfolio) VALUES (?,?,?,?,?,?,?,?,?,?)',
              [$uid, $v['full_name'], $v['email'], $v['phone'], $v['county'], $v['creative_type'], $v['brand_name'], $v['description'], $v['motivation'], json_encode($saved)]);
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); foreach ($saved as $s) delete_upload('applications', $s); throw $ex; }
        notify_admins('New seller application', $v['brand_name'] . ' (' . $v['full_name'] . ') applied to sell.', 'admin/applications.php');
        login_user(['id' => $uid, 'role' => 'seller']);
        flash('success', 'Application submitted! We will review it shortly. You can check the status below.');
        redirect('seller/status.php');
    }
}
include __DIR__ . '/includes/header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="container py-4 py-lg-5">
  <div class="row g-5">
    <div class="col-lg-5">
      <span class="eyebrow">Sell on Sana E-Shop</span>
      <h1 class="mt-2 mb-3" style="font-size:clamp(2rem,4vw,3rem)">Open your creative shop.</h1>
      <p class="text-muted mb-4">Tell us about your work. Our team reviews every application to keep the marketplace authentic and high quality.</p>
      <ul class="list-unstyled">
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-1 text-terracotta mt-1"></i><div><strong>Apply</strong><div class="small text-muted">Share your story and sample photographs.</div></div></li>
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-2 text-terracotta mt-1"></i><div><strong>Get approved</strong><div class="small text-muted">An administrator reviews your application.</div></div></li>
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-3 text-terracotta mt-1"></i><div><strong>Start selling</strong><div class="small text-muted">Your shop is created. Add products and receive orders.</div></div></li>
      </ul>
    </div>
    <div class="col-lg-7">
      <?php if ($u): ?>
        <div class="card-form text-center"><div class="empty-state__icon mx-auto"><i class="fa-solid fa-user-check"></i></div><h3>You're signed in as <?= e($u['full_name']) ?></h3>
          <p class="text-muted">Seller applications create a separate seller account. Please log out and apply with the email you want to use for your shop.</p>
          <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn btn-brand">Log out and apply</button></form></div>
      <?php else: ?>
      <form method="post" enctype="multipart/form-data" class="card-form" novalidate>
        <?= csrf_field() ?>
        <h3 class="mb-4">Seller application</h3>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control<?= $inv('full_name') ?>" name="full_name" value="<?= e($v['full_name']) ?>" placeholder="Your full name" required><?= field_error($errors, 'full_name') ?></div>
          <div class="col-md-6"><label class="form-label">Email address</label><input class="form-control<?= $inv('email') ?>" type="email" name="email" value="<?= e($v['email']) ?>" placeholder="you@example.com" required><?= field_error($errors, 'email') ?></div>
          <div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= e($v['phone']) ?>" placeholder="07XX XXX XXX" required><?= field_error($errors, 'phone') ?></div>
          <div class="col-md-6"><label class="form-label">County / location</label><select class="form-select<?= $inv('county') ?>" name="county" required><?= county_options($v['county']) ?></select><?= field_error($errors, 'county') ?></div>
          <div class="col-md-6"><label class="form-label">Type of creative work</label><select class="form-select<?= $inv('creative_type') ?>" name="creative_type" required><option value="">Select…</option>
            <?php foreach (creative_types() as $k => $l): ?><option value="<?= $k ?>" <?= $v['creative_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= field_error($errors, 'creative_type') ?></div>
          <div class="col-md-6"><label class="form-label">Business or brand name</label><input class="form-control<?= $inv('brand_name') ?>" name="brand_name" value="<?= e($v['brand_name']) ?>" placeholder="e.g. Mama Wanjiku Beads" required><?= field_error($errors, 'brand_name') ?></div>
          <div class="col-12"><label class="form-label">Describe your work</label><textarea class="form-control<?= $inv('description') ?>" name="description" placeholder="What do you make, what materials and techniques do you use?" required><?= e($v['description']) ?></textarea><?= field_error($errors, 'description') ?></div>
          <div class="col-12"><label class="form-label">Why do you want to sell on Sana E-Shop?</label><textarea class="form-control<?= $inv('motivation') ?>" name="motivation" style="min-height:80px" required><?= e($v['motivation']) ?></textarea><?= field_error($errors, 'motivation') ?></div>
          <div class="col-12"><label class="form-label">Sample photographs / portfolio <span class="text-muted fw-normal">(up to 6 images, 3 MB each)</span></label>
            <label class="file-drop d-block" style="cursor:pointer"><i class="fa-solid fa-cloud-arrow-up fa-lg mb-2"></i><div>Click to choose images</div><input type="file" name="portfolio[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden data-preview="#portPrev"></label>
            <div class="img-preview" id="portPrev"></div><?= field_error($errors, 'portfolio') ?></div>
          <div class="col-12"><hr class="my-1"><h4 class="mt-3 mb-0">Create your login</h4><div class="form-text">You will use this to check your application status and, once approved, manage your shop.</div></div>
          <div class="col-md-6"><label class="form-label">Password</label><input class="form-control<?= $inv('password') ?>" id="pw" type="password" name="password" placeholder="8+ characters" autocomplete="new-password" required><?= field_error($errors, 'password') ?></div>
          <div class="col-md-6"><label class="form-label">Confirm password</label><input class="form-control<?= $inv('password2') ?>" type="password" name="password2" data-match="#pw" placeholder="Repeat password" autocomplete="new-password" required><?= field_error($errors, 'password2') ?></div>
          <div class="col-12 d-grid mt-3"><button class="btn btn-brand btn-lg" type="submit">Submit application</button></div>
        </div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
