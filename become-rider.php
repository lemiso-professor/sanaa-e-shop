<?php
require_once __DIR__ . '/includes/bootstrap.php';
$navActive = 'ride'; $pageTitle = 'Become a rider';
$u = require_login();
if ($u['role'] === 'admin') abort(403, 'Administrators cannot apply as riders.');
$rider = row('SELECT * FROM riders WHERE user_id = ?', [$u['id']]);
$app = row('SELECT * FROM rider_applications WHERE user_id = ?', [$u['id']]);
$errors = [];
$v = ['full_name' => $u['full_name'], 'phone' => (string)$u['phone'], 'county' => '', 'town' => '', 'vehicle_type' => '', 'plate' => '',
      'coverage' => '', 'experience' => '', 'motivation' => ''];

// A previously rejected applicant may re-apply; a pending or approved one may not.
$canApply = !$rider && (!$app || $app['status'] === 'rejected');
if ($canApply && is_post()) {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $v['plate'] = strtoupper(mb_substr($v['plate'], 0, 20));
    if (strlen($v['full_name']) < 2) $errors['full_name'] = 'Please enter your full name.';
    if (!validate_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (!in_array($v['county'], kenya_counties(), true)) $errors['county'] = 'Select your county.';
    if (strlen($v['town']) < 2) $errors['town'] = 'Enter your town or area.';
    if (!isset(RIDER_VEHICLES[$v['vehicle_type']])) $errors['vehicle_type'] = 'Choose how you deliver.';
    if (strlen($v['experience']) < 20) $errors['experience'] = 'Tell us about your delivery experience (at least 20 characters).';
    if (!$errors) {
        $cov = mb_substr($v['coverage'], 0, 255);
        if ($app) {
            q("UPDATE rider_applications SET full_name=?, phone=?, county=?, town=?, vehicle_type=?, plate=?, coverage=?, experience=?, motivation=?, status='pending', admin_note=NULL, reviewed_by=NULL, reviewed_at=NULL WHERE id=?",
              [$v['full_name'], $v['phone'], $v['county'], $v['town'], $v['vehicle_type'], $v['plate'] ?: null, $cov, $v['experience'], mb_substr($v['motivation'], 0, 1000), $app['id']]);
        } else {
            q('INSERT INTO rider_applications (user_id, full_name, phone, county, town, vehicle_type, plate, coverage, experience, motivation) VALUES (?,?,?,?,?,?,?,?,?,?)',
              [$u['id'], $v['full_name'], $v['phone'], $v['county'], $v['town'], $v['vehicle_type'], $v['plate'] ?: null, $cov, $v['experience'], mb_substr($v['motivation'], 0, 1000)]);
        }
        notify_admins('New rider application', $v['full_name'] . ' (' . $v['town'] . ', ' . $v['county'] . ') applied to become a rider.', 'admin/riders.php');
        flash('success', 'Application submitted! We will review it and let you know.');
        redirect('become-rider.php');
    }
}
include __DIR__ . '/includes/header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="container py-4 py-lg-5">
  <div class="row g-5">
    <div class="col-lg-5">
      <span class="eyebrow">Ride with Sanaa E-Shop</span>
      <h1 class="mt-2 mb-3" style="font-size:clamp(2rem,4vw,3rem)">Deliver. Earn. Build your name.</h1>
      <p class="text-muted mb-4">Customers can choose you to deliver their orders. The more deliveries you complete, the more you stand out, and top riders get a <strong>Recommended</strong> badge.</p>
      <ul class="list-unstyled">
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-1 text-terracotta mt-1"></i><div><strong>Apply</strong><div class="small text-muted">Tell us where you ride and how you deliver.</div></div></li>
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-2 text-terracotta mt-1"></i><div><strong>Get approved</strong><div class="small text-muted">An administrator reviews your application.</div></div></li>
        <li class="d-flex gap-3 mb-3"><i class="fa-solid fa-3 text-terracotta mt-1"></i><div><strong>Receive jobs</strong><div class="small text-muted">Customers in your county can pick you at checkout. You collect from the seller and deliver.</div></div></li>
      </ul>
    </div>
    <div class="col-lg-7">
      <?php if ($rider): ?>
        <div class="panel text-center py-5">
          <i class="fa-solid fa-circle-check fa-2x text-success mb-3"></i>
          <h3>You are an approved rider</h3>
          <p class="text-muted"><?= $rider['status'] === 'suspended' ? 'Your rider account is currently suspended. Please contact support.' : 'Open your rider dashboard to see your delivery jobs.' ?></p>
          <?php if ($rider['status'] !== 'suspended'): ?><a class="btn btn-brand" href="<?= url('rider/index.php') ?>">Go to rider dashboard</a><?php endif; ?>
        </div>
      <?php elseif ($app && $app['status'] === 'pending'): ?>
        <div class="panel text-center py-5">
          <i class="fa-solid fa-hourglass-half fa-2x text-warning mb-3"></i>
          <h3>Application under review</h3>
          <p class="text-muted mb-0">Thanks <?= e($app['full_name']) ?>. We received your application on <?= e(dt($app['created_at'], 'd M Y')) ?> and will notify you once it has been reviewed.</p>
        </div>
      <?php else: ?>
        <form method="post" class="panel" novalidate><?= csrf_field() ?>
          <h3 class="mb-3">Rider application</h3>
          <?php if ($app && $app['status'] === 'rejected'): ?><div class="alert alert-warning small">Your earlier application was not approved<?= $app['admin_note'] ? ': ' . e($app['admin_note']) : '' ?>. You can update your details and apply again.</div><?php endif; ?>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control<?= $inv('full_name') ?>" name="full_name" value="<?= e($v['full_name']) ?>" required><?= field_error($errors, 'full_name') ?></div>
            <div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= e($v['phone']) ?>" placeholder="07XX XXX XXX" required><?= field_error($errors, 'phone') ?></div>
            <div class="col-md-6"><label class="form-label">County you ride in</label><select class="form-select<?= $inv('county') ?>" name="county" required><?= county_options($v['county']) ?></select><?= field_error($errors, 'county') ?></div>
            <div class="col-md-6"><label class="form-label">Town / base area</label><input class="form-control<?= $inv('town') ?>" name="town" value="<?= e($v['town']) ?>" placeholder="e.g. Westlands" required><?= field_error($errors, 'town') ?></div>
            <div class="col-md-6"><label class="form-label">How do you deliver?</label><select class="form-select<?= $inv('vehicle_type') ?>" name="vehicle_type" required><option value="">Choose…</option>
              <?php foreach (RIDER_VEHICLES as $k => $l): ?><option value="<?= e($k) ?>" <?= $v['vehicle_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= field_error($errors, 'vehicle_type') ?></div>
            <div class="col-md-6"><label class="form-label">Number plate <span class="text-muted fw-normal">(if any)</span></label><input class="form-control" name="plate" value="<?= e($v['plate']) ?>" maxlength="20" placeholder="e.g. KMFA 123X"></div>
            <div class="col-12"><label class="form-label">Areas you cover <span class="text-muted fw-normal">(optional)</span></label><input class="form-control" name="coverage" value="<?= e($v['coverage']) ?>" maxlength="255" placeholder="e.g. CBD, Westlands, Kilimani, Lavington"></div>
            <div class="col-12"><label class="form-label">Your delivery experience</label><textarea class="form-control<?= $inv('experience') ?>" name="experience" rows="3" placeholder="How long have you been delivering, and for whom?" required><?= e($v['experience']) ?></textarea><?= field_error($errors, 'experience') ?></div>
            <div class="col-12"><label class="form-label">Anything else? <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" name="motivation" rows="2" maxlength="1000"><?= e($v['motivation']) ?></textarea></div>
            <div class="col-12"><button class="btn btn-brand btn-lg">Submit application</button></div>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
