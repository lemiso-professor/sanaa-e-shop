<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_login();
if (is_post()) {
    if (post('action') === 'read_all') q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$u['id']]);
    redirect('notifications.php');
}
// Opening a link marks that notification read.
if ($id = (int)get('go')) {
    $n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $u['id']]);
    if ($n) { q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$id]); redirect($n['link'] ?: 'notifications.php'); }
}
$list = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 60', [$u['id']]);

if ($u['role'] === 'customer') { $pageTitle = 'Notifications'; include __DIR__ . '/includes/header.php'; echo '<div class="container py-4 py-lg-5" style="max-width:820px">'; }
else { $dash = $u['role'] === 'admin' ? 'admin' : 'seller'; $active = ''; $pageTitle = 'Notifications'; include __DIR__ . '/includes/dash_header.php'; }
?>
<div class="page-actions"><h1>Notifications</h1>
  <?php if ($list): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-ghost btn-sm">Mark all as read</button></form><?php endif; ?></div>
<?php if ($list): ?><div class="panel p-0">
  <?php foreach ($list as $n): ?>
    <a href="<?= url('notifications.php?go=' . (int)$n['id']) ?>" class="d-flex gap-3 p-3 text-decoration-none text-dark border-bottom" style="<?= $n['is_read'] ? '' : 'background:var(--terracotta-100)' ?>">
      <i class="fa-regular fa-bell mt-1 <?= $n['is_read'] ? 'text-muted' : 'text-terracotta' ?>"></i>
      <div class="flex-grow-1"><div class="fw-medium"><?= e($n['title']) ?></div><div class="small text-muted"><?= e($n['message']) ?></div></div>
      <small class="text-muted text-nowrap"><?= dt($n['created_at'], 'd M, H:i') ?></small></a>
  <?php endforeach; ?></div>
<?php else: echo empty_state('fa-bell', 'You are all caught up', 'New updates about orders and applications will appear here.'); endif; ?>
<?php if ($u['role'] === 'customer') { echo '</div>'; include __DIR__ . '/includes/footer.php'; } else include __DIR__ . '/includes/dash_footer.php'; ?>
