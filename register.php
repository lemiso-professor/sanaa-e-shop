<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) redirect(home_for($u));
$errors = []; $v = ['full_name' => '', 'email' => '', 'phone' => ''];

if (is_post()) {
    foreach ($v as $k => $_) $v[$k] = post($k);
    $v['email'] = strtolower($v['email']);
    $pw = (string)($_POST['password'] ?? ''); $pw2 = (string)($_POST['password2'] ?? '');
    if (strlen($v['full_name']) < 2 || strlen($v['full_name']) > 120) $errors['full_name'] = 'Please enter your full name.';
    if (!validate_email($v['email'])) $errors['email'] = 'Enter a valid email address.';
    elseif (val('SELECT id FROM users WHERE email = ?', [$v['email']])) $errors['email'] = 'An account with this email already exists.';
    if (!validate_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if ($e = strong_password($pw)) $errors['password'] = $e;
    if ($pw !== $pw2) $errors['password2'] = 'Passwords do not match.';
    if (!$errors) {
        q('INSERT INTO users (role, status, full_name, email, phone, password_hash) VALUES (?,?,?,?,?,?)', ['customer', 'active', $v['full_name'], $v['email'], $v['phone'], password_hash($pw, PASSWORD_DEFAULT)]);
        $uid = (int)db()->lastInsertId();
        q('INSERT INTO customer_profiles (user_id) VALUES (?)', [$uid]);
        login_user(['id' => $uid, 'role' => 'customer']);
        flash('success', 'Welcome to Sana E-Shop! Your account is ready.');
        redirect('customer/index.php');
    }
}
$pageTitle = 'Create account'; $noFlash = true;
include __DIR__ . '/includes/header.php';
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="auth-wrap">
  <div class="auth-split">
    <div class="auth-split__art"><span class="eyebrow" style="color:#F0C5AF">Join Sana E-Shop</span><h2 class="mt-2">Shop original, handmade, Kenyan.</h2><p>Save favourites, track every order and review the pieces you love.</p></div>
    <div class="auth-split__form">
      <h1 class="mb-1" style="font-size:var(--fs-2xl)">Create your account</h1>
      <p class="text-muted small mb-4">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="full_name">Full name</label><input class="form-control<?= $inv('full_name') ?>" id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" placeholder="Jane Wanjiru" required><?= field_error($errors, 'full_name') ?></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control<?= $inv('email') ?>" id="email" type="email" name="email" value="<?= e($v['email']) ?>" placeholder="you@example.com" required><?= field_error($errors, 'email') ?></div>
        <div class="mb-3"><label class="form-label" for="phone">Phone number</label><input class="form-control<?= $inv('phone') ?>" id="phone" name="phone" value="<?= e($v['phone']) ?>" placeholder="07XX XXX XXX" required><?= field_error($errors, 'phone') ?></div>
        <div class="row g-3 mb-4">
          <div class="col-sm-6"><label class="form-label" for="pw">Password</label><input class="form-control<?= $inv('password') ?>" id="pw" type="password" name="password" placeholder="8+ characters" autocomplete="new-password" required><?= field_error($errors, 'password') ?></div>
          <div class="col-sm-6"><label class="form-label" for="pw2">Confirm password</label><input class="form-control<?= $inv('password2') ?>" id="pw2" type="password" name="password2" data-match="#pw" placeholder="Repeat password" autocomplete="new-password" required><?= field_error($errors, 'password2') ?></div>
        </div>
        <button class="btn btn-brand btn-lg w-100" type="submit">Create account</button>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
