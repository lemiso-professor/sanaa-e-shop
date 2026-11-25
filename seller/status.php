<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_role('seller');
$app = row('SELECT * FROM seller_applications WHERE user_id = ?', [$u['id']]);
if ($u['status'] === 'active' && row('SELECT id FROM seller_shops WHERE user_id = ?', [$u['id']])) redirect('seller/index.php');
$pageTitle = 'Application status';
include __DIR__ . '/../includes/header.php';
$state = $app['status'] ?? 'pending';
$cfg = ['pending' => ['fa-hourglass-half', 'Application under review', 'Thank you for applying! Our team is reviewing your application. You will be notified in your account once a decision is made. This normally takes 1–3 working days.'],
        'approved' => ['fa-circle-check', 'Approved', 'Your application was approved.'],
        'rejected' => ['fa-circle-xmark', 'Application not approved', 'Unfortunately your application was not approved this time.']][$state];
if ($u['status'] === 'suspended') $cfg = ['fa-ban', 'Account suspended', 'Your seller account is suspended. Please contact support.'];
?>
<div class="container py-5" style="max-width:760px">
  <div class="panel text-center py-5">
    <div class="empty-state__icon mx-auto" style="<?= $state === 'rejected' ? 'background:#F8E4E4;color:var(--error)' : '' ?>"><i class="fa-solid <?= $cfg[0] ?>"></i></div>
    <span class="eyebrow">Seller application</span>
    <h1 class="mt-2 mb-2" style="font-size:var(--fs-2xl)"><?= e($cfg[1]) ?></h1>
    <p class="text-muted mx-auto" style="max-width:32rem"><?= e($cfg[2]) ?></p>
    <?php if ($app && $app['admin_note'] && $state === 'rejected'): ?><div class="alert alert-warning text-start mx-auto" style="max-width:32rem"><strong>Reviewer note:</strong> <?= e($app['admin_note']) ?></div><?php endif; ?>
    <?php if ($app): ?><div class="text-start mx-auto mt-4 p-4 rounded" style="background:var(--surface);max-width:32rem"><dl class="detail-list">
      <dt>Brand</dt><dd><?= e($app['brand_name']) ?></dd><dt>Type of work</dt><dd><?= e(creative_types()[$app['creative_type']] ?? '') ?></dd><dt>Submitted</dt><dd><?= dt($app['created_at']) ?></dd><dt>Status</dt><dd><?= status_badge($state) ?></dd><?php if ($app['reviewed_at']): ?><dt>Reviewed</dt><dd><?= dt($app['reviewed_at']) ?></dd><?php endif; ?></dl></div><?php endif; ?>
    <div class="mt-4 d-flex gap-2 justify-content-center"><a class="btn btn-ghost" href="<?= url('index.php') ?>">Browse the shop</a>
      <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="btn btn-brand">Log out</button></form></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
