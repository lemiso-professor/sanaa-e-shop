<?php
require_once __DIR__ . '/includes/bootstrap.php';
$navActive = 'creators'; $pageTitle = 'Creators';
$shops = rows("SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.shop_id=s.id AND p.status='approved' AND p.is_available=1) AS n FROM seller_shops s WHERE s.status='active' ORDER BY s.name");
include __DIR__ . '/includes/header.php';
?>
<div class="container">
  <div class="page-head"><span class="eyebrow">Meet the makers</span><h1>Kenyan creators</h1><p>Every shop is run by an independent, reviewed Kenyan artist or maker.</p></div>
  <?php if ($shops): ?><div class="row g-4"><?php foreach ($shops as $s): ?>
    <div class="col-md-6 col-lg-4"><a class="creator-card" href="<?= url('shop.php?slug=' . urlencode($s['slug'])) ?>">
      <div class="creator-card__banner" style="background-image:url('<?= e($s['banner'] ? upload_url('shops', $s['banner']) : asset('img/pattern.svg')) ?>')"></div>
      <img class="creator-card__logo" src="<?= e(upload_url('shops', $s['logo'])) ?>" alt="">
      <div class="creator-card__body"><h3><?= e($s['name']) ?></h3><small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i><?= e($s['location']) ?> · <?= (int)$s['n'] ?> products</small><p><?= e($s['description']) ?></p></div></a></div>
  <?php endforeach; ?></div>
  <?php else: echo empty_state('fa-store', 'No creators yet', 'Be the first to open a shop.', 'Become a seller', 'become-seller.php'); endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
