<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$errors = []; $pwErrors = [];
if (is_post()) {
    if (post('action') === 'settings') {
        $fee = post('shipping_fee'); $free = post('free_shipping_threshold'); $email = post('contact_email');
        if (!is_numeric($fee) || $fee < 0) $errors['shipping_fee'] = 'Enter a valid amount.';
        if (!is_numeric($free) || $free < 0) $errors['free_shipping_threshold'] = 'Enter a valid amount (0 disables free shipping).';
        if ($email !== '' && !validate_email($email)) $errors['contact_email'] = 'Invalid email.';
        if (!$errors) {
            foreach (['shipping_fee', 'free_shipping_threshold', 'mpesa_till', 'mpesa_name', 'contact_email', 'contact_phone', 'contact_address'] as $k) save_setting($k, mb_substr(post($k), 0, 200));
            flash('success', 'Settings saved.'); redirect('admin/settings.php');
        }
    } elseif (post('action') === 'account') {
        $name = post('full_name'); $mail = strtolower(post('email')); $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['password'] ?? ''); $new2 = (string)($_POST['password2'] ?? '');
        if (strlen($name) < 2) $pwErrors['full_name'] = 'Enter a name.';
        if (!validate_email($mail)) $pwErrors['email'] = 'Enter a valid email.';
        elseif (val('SELECT id FROM users WHERE email = ? AND id <> ?', [$mail, $admin['id']])) $pwErrors['email'] = 'Email already in use.';
        if ($new !== '' || $new2 !== '') {
            if (!password_verify($cur, (string)val('SELECT password_hash FROM users WHERE id = ?', [$admin['id']]))) $pwErrors['current'] = 'Current password is incorrect.';
            if ($e = strong_password($new)) $pwErrors['password'] = $e;
            if ($new !== $new2) $pwErrors['password2'] = 'Passwords do not match.';
        } elseif (strtolower($mail) !== strtolower($admin['email']) && !password_verify($cur, (string)val('SELECT password_hash FROM users WHERE id = ?', [$admin['id']]))) {
            $pwErrors['current'] = 'Enter your current password to change your email.';
        }
        if (!$pwErrors) {
            q('UPDATE users SET full_name = ?, email = ? WHERE id = ?', [$name, $mail, $admin['id']]);
            if ($new !== '') { q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]); session_regenerate_id(true); }
            flash('success', 'Your admin account was updated.'); redirect('admin/settings.php');
        }
    }
}
$admin = row('SELECT * FROM users WHERE id = ?', [$admin['id']]);
$dash = 'admin'; $active = 'settings'; $pageTitle = 'Settings';
include __DIR__ . '/../includes/dash_header.php';
$bad = fn($a, $k) => isset($a[$k]) ? ' is-invalid' : '';
$default = password_verify('Admin@12345', $admin['password_hash']);
?>
<div class="page-actions"><h1>Settings</h1></div>
<?php if ($default): ?><div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i><strong>You are still using the default admin password.</strong> Change it below before putting the site online.</div><?php endif; ?>
<div class="row g-4">
  <div class="col-xl-7"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="settings"><h3 class="mb-3">Marketplace settings</h3><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Shipping fee per seller (KES)</label><input class="form-control<?= $bad($errors, 'shipping_fee') ?>" name="shipping_fee" value="<?= e(post('shipping_fee', setting('shipping_fee', '300'))) ?>"><?= field_error($errors, 'shipping_fee') ?></div>
    <div class="col-md-6"><label class="form-label">Free shipping above (KES)</label><input class="form-control<?= $bad($errors, 'free_shipping_threshold') ?>" name="free_shipping_threshold" value="<?= e(post('free_shipping_threshold', setting('free_shipping_threshold', '0'))) ?>"><div class="form-text">Per seller order. Set 0 to disable.</div><?= field_error($errors, 'free_shipping_threshold') ?></div>
    <div class="col-md-6"><label class="form-label">M-Pesa Till / Paybill</label><input class="form-control" name="mpesa_till" value="<?= e(setting('mpesa_till')) ?>"></div>
    <div class="col-md-6"><label class="form-label">M-Pesa account name</label><input class="form-control" name="mpesa_name" value="<?= e(setting('mpesa_name')) ?>"></div>
    <div class="col-md-6"><label class="form-label">Contact email</label><input class="form-control<?= $bad($errors, 'contact_email') ?>" name="contact_email" value="<?= e(setting('contact_email')) ?>"><?= field_error($errors, 'contact_email') ?></div>
    <div class="col-md-6"><label class="form-label">Contact phone</label><input class="form-control" name="contact_phone" value="<?= e(setting('contact_phone')) ?>"></div>
    <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="contact_address" value="<?= e(setting('contact_address')) ?>"></div>
    <div class="col-12"><button class="btn btn-brand">Save settings</button></div></div></form></div>
  <div class="col-xl-5"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="account"><h3 class="mb-3">Admin login &amp; password</h3>
    <div class="mb-3"><label class="form-label">Name</label><input class="form-control<?= $bad($pwErrors, 'full_name') ?>" name="full_name" value="<?= e($admin['full_name']) ?>"><?= field_error($pwErrors, 'full_name') ?></div>
    <div class="mb-3"><label class="form-label">Email (login)</label><input class="form-control<?= $bad($pwErrors, 'email') ?>" type="email" name="email" value="<?= e($admin['email']) ?>"><?= field_error($pwErrors, 'email') ?></div>
    <div class="mb-3"><label class="form-label">Current password</label><input class="form-control<?= $bad($pwErrors, 'current') ?>" type="password" name="current" autocomplete="current-password"><?= field_error($pwErrors, 'current') ?></div>
    <div class="mb-3"><label class="form-label">New password <span class="text-muted fw-normal">(leave blank to keep)</span></label><input class="form-control<?= $bad($pwErrors, 'password') ?>" id="npw" type="password" name="password" autocomplete="new-password"><?= field_error($pwErrors, 'password') ?></div>
    <div class="mb-3"><label class="form-label">Confirm new password</label><input class="form-control<?= $bad($pwErrors, 'password2') ?>" type="password" name="password2" data-match="#npw" autocomplete="new-password"><?= field_error($pwErrors, 'password2') ?></div>
    <button class="btn btn-brand">Update account</button></form></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
