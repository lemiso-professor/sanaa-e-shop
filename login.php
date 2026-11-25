<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($u = current_user()) redirect(home_for($u));
$next = safe_next(get('next', post('next')));
$error = null; $email = '';

if (is_post()) {
    $email = strtolower(post('email')); $pass = (string)($_POST['password'] ?? '');
    // Simple brute-force throttle (per session): 5 failures -> 5 minute lock.
    $t = &$_SESSION['login_fail'];
    if (!empty($t['until']) && $t['until'] > time()) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } else {
        $user = $email !== '' ? row('SELECT * FROM users WHERE email = ?', [$email]) : null;
        // Always run password_verify to keep timing similar.
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltuQ9m0WgZ0k7Q0kqkqkqkqkqkqkqkqkq';
        $ok = password_verify($pass, $hash) && $user;
        if (!$ok) {
            $t['n'] = ($t['n'] ?? 0) + 1; if ($t['n'] >= 5) { $t = ['n' => 0, 'until' => time() + 300]; }
            $error = 'Incorrect email or password.';
        } elseif ($user['status'] === 'suspended') {
            $error = 'This account has been suspended. Please contact support.';
        } else {
            $t = [];
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
            login_user($user);
            flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');
            if ($user['role'] === 'customer' && $next) redirect($next);
            redirect(home_for($user));
        }
    }
}
$pageTitle = 'Log in'; $noFlash = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="auth-split">
    <div class="auth-split__art"><span class="eyebrow" style="color:#F0C5AF">Welcome back</span><h2 class="mt-2">Discover Kenyan creativity.</h2><p>Log in to track orders, save favourites and manage your shop.</p></div>
    <div class="auth-split__form">
      <h1 class="mb-1" style="font-size:var(--fs-2xl)">Log in</h1>
      <p class="text-muted small mb-4">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
      <?php render_flash(); ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" novalidate>
        <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" required autofocus></div>
        <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control" id="password" type="password" name="password" placeholder="Your password" autocomplete="current-password" required></div>
        <button class="btn btn-brand btn-lg w-100" type="submit">Log in</button>
      </form>
      <hr class="my-4"><p class="small text-muted mb-0">Want to sell? <a href="<?= url('become-seller.php') ?>">Apply to become a seller</a></p>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
