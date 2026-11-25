<?php
require_once __DIR__ . '/includes/bootstrap.php';
$shop = row('SELECT * FROM seller_shops WHERE slug = ?', [get('slug')]);
if (!$shop || $shop['status'] !== 'active') abort(404, 'This shop could not be found.');
$sort = get('sort', 'newest');
$order = ['newest' => 'p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC'][$sort] ?? 'p.created_at DESC';
$products = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . ' WHERE ' . PUBLIC_WHERE . " AND p.shop_id = ? ORDER BY $order", [$shop['id']]);
$rating = row('SELECT ROUND(AVG(r.rating),1) a, COUNT(*) n FROM reviews r JOIN products p ON p.id = r.product_id WHERE p.shop_id = ?', [$shop['id']]);
$pageTitle = $shop['name'];
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid px-0"><div class="container"><div class="shop-banner" style="background-image:url('<?= e($shop['banner'] ? upload_url('shops', $shop['banner']) : asset('img/pattern.svg')) ?>')"></div></div></div>
<div class="container">
  <div class="shop-head">
    <img src="<?= e(upload_url('shops', $shop['logo'])) ?>" alt="">
    <div class="pb-2"><span class="eyebrow">Creator shop</span><h1 class="mb-1"><?= e($shop['name']) ?></h1>
      <div class="text-muted small"><i class="fa-solid fa-location-dot me-1"></i><?= e($shop['location']) ?>
        <?php if ($rating['n']): ?> · <?= stars((float)$rating['a'], true) ?> (<?= (int)$rating['n'] ?>)<?php endif; ?> · <?= count($products) ?> products</div></div>
  </div>
  <div class="row g-4 mt-1"><div class="col-lg-8"><p style="color:var(--text-2);max-width:42rem"><?= nl2br(e($shop['description'])) ?></p></div>
    <div class="col-lg-4 small text-muted">
      <?php if ($shop['phone']): ?><div><i class="fa-solid fa-phone me-2 text-forest"></i><?= e($shop['phone']) ?></div><?php endif; ?>
      <?php if ($shop['email']): ?><div><i class="fa-solid fa-envelope me-2 text-forest"></i><?= e($shop['email']) ?></div><?php endif; ?></div></div>
  <div class="d-flex justify-content-between align-items-center mt-5 mb-3"><h2 class="mb-0">Products</h2>
    <form method="get"><input type="hidden" name="slug" value="<?= e($shop['slug']) ?>"><select class="form-select form-select-sm" name="sort" onchange="this.form.submit()" style="width:auto">
      <?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $k => $l): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form></div>
  <?php if ($products): ?><div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4"><?php foreach ($products as $p): ?><div class="col"><?= product_card($p) ?></div><?php endforeach; ?></div>
  <?php else: echo empty_state('fa-box-open', 'This shop has no products yet', 'New creations will appear here soon.'); endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
