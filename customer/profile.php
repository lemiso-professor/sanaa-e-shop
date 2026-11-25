<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$prof = row('SELECT * FROM customer_profiles WHERE user_id = ?', [$u['id']]) ?: ['county' => '', 'town' => '', 'date_of_birth' => ''];
$errors = []; $pwErrors = [];

if (is_post()) {
    if (post('action') === 'profile') {
        $d = ['full_name' => post('full_name'), 'phone' => post('phone'), 'county' => post('county'), 'town' => post('town'), 'dob' => post('dob')];
        if (strlen($d['full_name']) < 2) $errors['full_name'] = 'Please enter your name.';
        if (!validate_phone($d['phone'])) $errors['phone'] = 'Enter a valid phone.';
        if ($d['county'] !== '' && !in_array($d['county'], kenya_counties(), true)) $errors['county'] = 'Invalid county.';
        if ($d['dob'] !== '' && !strtotime($d['dob'])) $errors['dob'] = 'Invalid date.';
        if (!$errors) {
            q('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$d['full_name'], $d['phone'], $u['id']]);
            q('INSERT INTO customer_profiles (user_id, county, town, date_of_birth) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE county = VALUES(county), town = VALUES(town), date_of_birth = VALUES(date_of_birth)',
              [$u['id'], $d['county'] ?: null, $d['town'] ?: null, $d['dob'] ?: null]);
            flash('success', 'Profile updated.'); redirect('customer/profile.php');
        }
        $prof = ['county' => $d['county'], 'town' => $d['town'], 'date_of_birth' => $d['dob']]; $u['full_name'] = $d['full_name']; $u['phone'] = $d['phone'];
    } elseif (post('action') === 'password') {
        $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['password'] ?? ''); $new2 = (string)($_POST['password2'] ?? '');
        $hash = val('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!password_verify($cur, $hash)) $pwErrors['current'] = 'Current password is incorrect.';
        if ($e = strong_password($new)) $pwErrors['password'] = $e;
        if ($new !== $new2) $pwErrors['password2'] = 'Passwords do not match.';
        if (!$pwErrors) { q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash('success', 'Password changed.'); redirect('customer/profile.php'); }
    }
}
$inv = fn($a, $k) => isset($a[$k]) ? ' is-invalid' : '';
account_start('profile', 'Account settings');
?>
<div class="page-actions"><h1>Account settings</h1></div>
<div class="row g-4">
  <div class="col-xl-7"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile"><h3 class="mb-3">Profile</h3>
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control<?= $inv($errors, 'full_name') ?>" name="full_name" value="<?= e($u['full_name']) ?>"><?= field_error($errors, 'full_name') ?></div>
      <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control<?= $inv($errors, 'phone') ?>" name="phone" value="<?= e($u['phone']) ?>"><?= field_error($errors, 'phone') ?></div>
      <div class="col-12"><label class="form-label">Email</label><input class="form-control" value="<?= e($u['email']) ?>" disabled><div class="form-text">Email cannot be changed. Contact support if needed.</div></div>
      <div class="col-md-6"><label class="form-label">County</label><select class="form-select" name="county"><?= county_options($prof['county'] ?? '') ?></select></div>
      <div class="col-md-6"><label class="form-label">Town</label><input class="form-control" name="town" value="<?= e($prof['town'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Date of birth <span class="text-muted fw-normal">(optional)</span></label><input class="form-control<?= $inv($errors, 'dob') ?>" type="date" name="dob" value="<?= e($prof['date_of_birth'] ?? '') ?>"></div>
      <div class="col-12"><button class="btn btn-brand" type="submit">Save changes</button></div>
    </div></form></div>
  <div class="col-xl-5"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password"><h3 class="mb-3">Change password</h3>
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control<?= $inv($pwErrors, 'current') ?>" type="password" name="current" autocomplete="current-password"><?= field_error($pwErrors, 'current') ?></div>
    <div class="mb-3"><label class="form-label">New password</label><input class="form-control<?= $inv($pwErrors, 'password') ?>" id="npw" type="password" name="password" autocomplete="new-password"><?= field_error($pwErrors, 'password') ?></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control<?= $inv($pwErrors, 'password2') ?>" type="password" name="password2" data-match="#npw" autocomplete="new-password"><?= field_error($pwErrors, 'password2') ?></div>
    <button class="btn btn-brand" type="submit">Update password</button></form></div>
</div>
<?php account_end(); ?>
