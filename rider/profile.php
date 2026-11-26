<?php
require_once __DIR__ . '/../includes/bootstrap.php';
[$user, $rider] = require_rider();
$errors = [];
$v = ['phone' => $rider['phone'], 'county' => $rider['county'], 'town' => $rider['town'], 'vehicle_type' => $rider['vehicle_type'],
      'plate' => (string)$rider['plate'], 'coverage' => (string)$rider['coverage'], 'fee' => (string)(int)$rider['fee']];
if (is_post()) {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $v['plate'] = strtoupper(mb_substr($v['plate'], 0, 20));
    if (!validate_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (!in_array($v['county'], kenya_counties(), true)) $errors['county'] = 'Select your county.';
    if (strlen($v['town']) < 2) $errors['town'] = 'Enter your town or area.';
    if (!isset(RIDER_VEHICLES[$v['vehicle_type']])) $errors['vehicle_type'] = 'Choose how you deliver.';
    if (!ctype_digit($v['fee']) || (int)$v['fee'] < 50 || (int)$v['fee'] > 2000) $errors['fee'] = 'Enter a fee between KES 50 and KES 2,000 per parcel.';
    if (!$errors) {
        q('UPDATE riders SET phone = ?, county = ?, town = ?, vehicle_type = ?, plate = ?, coverage = ?, fee = ? WHERE id = ?',
          [$v['phone'], $v['county'], $v['town'], $v['vehicle_type'], $v['plate'] ?: null, mb_substr($v['coverage'], 0, 255), (int)$v['fee'], $rider['id']]);
        flash('success', 'Profile updated.'); redirect('rider/profile.php');
    }
}
$dash = 'rider'; $active = 'profile'; $pageTitle = 'My profile';
include __DIR__ . '/../includes/dash_header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="page-actions"><h1>My rider profile</h1></div>
<form method="post" class="card-form" style="max-width:720px" novalidate><?= csrf_field() ?>
  <p class="text-muted small">This is what customers see when choosing a rider at checkout.</p>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= e($v['phone']) ?>"><?= field_error($errors, 'phone') ?></div>
    <div class="col-md-6"><label class="form-label">Fee per parcel (KES)</label><input class="form-control<?= $inv('fee') ?>" name="fee" value="<?= e($v['fee']) ?>" inputmode="numeric"><?= field_error($errors, 'fee') ?></div>
    <div class="col-md-6"><label class="form-label">County</label><select class="form-select<?= $inv('county') ?>" name="county"><?= county_options($v['county']) ?></select><?= field_error($errors, 'county') ?></div>
    <div class="col-md-6"><label class="form-label">Town / base area</label><input class="form-control<?= $inv('town') ?>" name="town" value="<?= e($v['town']) ?>"><?= field_error($errors, 'town') ?></div>
    <div class="col-md-6"><label class="form-label">Vehicle</label><select class="form-select<?= $inv('vehicle_type') ?>" name="vehicle_type"><?php foreach (RIDER_VEHICLES as $k => $l): ?><option value="<?= e($k) ?>" <?= $v['vehicle_type'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= field_error($errors, 'vehicle_type') ?></div>
    <div class="col-md-6"><label class="form-label">Number plate</label><input class="form-control" name="plate" value="<?= e($v['plate']) ?>" maxlength="20"></div>
    <div class="col-12"><label class="form-label">Areas you cover</label><input class="form-control" name="coverage" value="<?= e($v['coverage']) ?>" maxlength="255" placeholder="e.g. CBD, Westlands, Kilimani"></div>
    <div class="col-12"><button class="btn btn-brand">Save profile</button></div>
  </div>
</form>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
