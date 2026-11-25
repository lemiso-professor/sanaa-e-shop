<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id = (int)get('id');
$p = row('SELECT ' . PRODUCT_COLS . ', s.logo AS shop_logo, s.location AS shop_location, s.description AS shop_desc ' . PRODUCT_FROM . ' WHERE p.id = ?', [$id]);
$user = current_user();
// Public may only see approved products; owners and admins may preview their own.
$canPreview = $user && ($user['role'] === 'admin' || ($user['role'] === 'seller' && val('SELECT id FROM seller_shops WHERE id = ? AND user_id = ?', [$p['shop_id'] ?? 0, $user['id']])));
if (!$p || (!$canPreview && !(row('SELECT 1 x ' . PRODUCT_FROM . ' WHERE p.id = ? AND ' . PUBLIC_WHERE, [$id])))) abort(404, 'This product is not available.');
$images = rows('SELECT filename FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order, id', [$id]);
if (!$images) $images = [['filename' => null]];
$reviews = rows('SELECT r.*, u.full_name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC', [$id]);
$related = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . ' WHERE ' . PUBLIC_WHERE . ' AND p.id <> ? AND (p.category_id = ? OR p.shop_id = ?) ORDER BY RAND() LIMIT 4', [$id, $p['category_id'] ?? 0, $p['shop_id']]);
$canReview = $user && $user['role'] === 'customer' && has_purchased((int)$user['id'], $id);
$myReview = $user ? row('SELECT * FROM reviews WHERE product_id = ? AND user_id = ?', [$id, $user['id']]) : null;
$inWish = in_array($id, wishlist_ids(), true);
$buyable = $p['status'] === 'approved' && $p['is_available'] && $p['stock'] > 0;
$pageTitle = $p['name'];
include __DIR__ . '/includes/header.php';
?>
<div class="container py-4 py-lg-5">
  <nav class="small text-muted mb-4"><a href="<?= url('products.php') ?>">Shop</a> / <a href="<?= url('products.php?category=' . urlencode($p['category_slug'] ?? '')) ?>"><?= e($p['category_name']) ?></a> / <?= e($p['name']) ?></nav>
  <?php if ($p['status'] !== 'approved'): ?><div class="alert alert-warning">Preview: this product is <strong><?= e($p['status']) ?></strong> and not visible to customers.</div><?php endif; ?>
  <div class="row g-5">
    <div class="col-lg-6">
      <div class="gallery__main"><img id="galleryMain" src="<?= e(upload_url('products', $images[0]['filename'])) ?>" alt="<?= e($p['name']) ?>"></div>
      <?php if (count($images) > 1): ?><div class="gallery__thumbs"><?php foreach ($images as $i => $im): ?>
        <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(upload_url('products', $im['filename'])) ?>"><img src="<?= e(upload_url('products', $im['filename'])) ?>" alt=""></button><?php endforeach; ?></div><?php endif; ?>
    </div>
    <div class="col-lg-6 product-info">
      <a class="eyebrow" href="<?= url('products.php?category=' . urlencode($p['category_slug'] ?? '')) ?>"><?= e($p['category_name']) ?></a>
      <h1><?= e($p['name']) ?></h1>
      <div class="d-flex align-items-center gap-2 mb-3">
        <?php if ($p['review_count']): ?><?= stars((float)$p['avg_rating'], true) ?> <a href="#reviews" class="small text-muted">(<?= (int)$p['review_count'] ?> reviews)</a><?php else: ?><span class="small text-muted">No reviews yet</span><?php endif; ?>
      </div>
      <div class="price mb-3"><?= money($p['price']) ?></div>
      <p class="mb-4" style="color:var(--text-2);white-space:pre-line"><?= e($p['description']) ?></p>
      <p class="small mb-4"><?php if (!$buyable): ?><span class="badge bg-secondary">Currently unavailable</span>
        <?php elseif ($p['stock'] <= 5): ?><span class="text-terracotta fw-medium"><i class="fa-solid fa-circle me-1" style="font-size:.5rem"></i>Only <?= (int)$p['stock'] ?> left in stock</span>
        <?php else: ?><span class="text-forest fw-medium"><i class="fa-solid fa-circle me-1" style="font-size:.5rem"></i>In stock (<?= (int)$p['stock'] ?> available)</span><?php endif; ?></p>
      <?php if ($buyable): ?>
      <form method="post" action="<?= url('cart_action.php') ?>" class="d-flex flex-wrap gap-3 align-items-center mb-3" data-ajax="cart" id="buyForm">
        <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
        <div class="qty"><button type="button" data-step="down" aria-label="Decrease">−</button><input type="number" name="quantity" value="1" min="1" max="<?= (int)$p['stock'] ?>" aria-label="Quantity"><button type="button" data-step="up" aria-label="Increase">+</button></div>
        <button class="btn btn-brand btn-lg" type="submit"><i class="fa-solid fa-bag-shopping me-2"></i>Add to cart</button>
        <button class="btn btn-accent btn-lg" type="submit" name="buy_now" value="1" formaction="<?= url('cart_action.php') ?>" onclick="this.form.removeAttribute('data-ajax')" data-no-load>Buy now</button>
      </form>
      <?php endif; ?>
      <form method="post" action="<?= url('wishlist_action.php') ?>" data-ajax="wishlist" class="mb-4"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $id ?>"><input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
        <button class="btn btn-ghost btn-sm" type="submit"><i class="<?= $inWish ? 'fa-solid' : 'fa-regular' ?> fa-heart text-terracotta me-1"></i> Wishlist</button></form>
      <a class="seller-box" href="<?= url('shop.php?slug=' . urlencode($p['shop_slug'])) ?>">
        <img src="<?= e(upload_url('shops', $p['shop_logo'])) ?>" alt="">
        <div class="flex-grow-1"><div class="small text-muted">Sold by</div><strong><?= e($p['shop_name']) ?></strong><div class="small text-muted"><i class="fa-solid fa-location-dot me-1"></i><?= e($p['shop_location']) ?></div></div>
        <i class="fa-solid fa-chevron-right text-muted"></i>
      </a>
      <ul class="list-unstyled small text-muted mt-4 mb-0"><li class="mb-1"><i class="fa-solid fa-truck-fast me-2 text-forest"></i>Seller arranges delivery with their courier. Shipping <?= e(money(setting('shipping_fee', '300'))) ?> per seller.</li><li><i class="fa-solid fa-mobile-screen-button me-2 text-forest"></i>Pay by M-Pesa or on delivery.</li></ul>
    </div>
  </div>

  <section id="reviews" class="mt-5 pt-4">
    <h2 class="mb-4">Customer reviews</h2>
    <div class="row g-5">
      <div class="col-lg-7">
        <?php if ($reviews): foreach ($reviews as $r): ?>
          <div class="review"><div class="d-flex justify-content-between"><strong><?= e($r['full_name']) ?></strong><small class="text-muted"><?= dt($r['created_at'], 'd M Y') ?></small></div><?= stars((float)$r['rating']) ?><p class="mb-0 mt-1"><?= e($r['comment']) ?></p></div>
        <?php endforeach; else: echo empty_state('fa-comments', 'No reviews yet', 'Be the first to share your experience once you have received this item.'); endif; ?>
      </div>
      <div class="col-lg-5">
        <?php if ($canReview): ?>
          <form method="post" action="<?= url('review_action.php') ?>" class="panel"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= $id ?>">
            <h3 class="mb-3"><?= $myReview ? 'Update your review' : 'Write a review' ?></h3>
            <div class="rating-input mb-2"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>" <?= ($myReview['rating'] ?? 5) == $i ? 'checked' : '' ?>><label for="r<?= $i ?>"><i class="fa-solid fa-star"></i></label><?php endfor; ?></div>
            <textarea class="form-control mb-3" name="comment" maxlength="1000" placeholder="How was the quality, fit and delivery?"><?= e($myReview['comment'] ?? '') ?></textarea>
            <button class="btn btn-brand" type="submit">Submit review</button></form>
        <?php elseif ($user && $user['role'] === 'customer'): ?>
          <div class="panel small text-muted"><i class="fa-solid fa-circle-info me-1"></i> Only customers whose order for this product was delivered can leave a review.</div>
        <?php elseif (!$user): ?>
          <div class="panel small text-muted"><a href="<?= url('login.php?next=' . urlencode($_SERVER['REQUEST_URI'])) ?>">Log in</a> to review products you have purchased.</div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($related): ?><section class="mt-5 pt-4"><h2 class="mb-4">You may also like</h2>
    <div class="row g-4 row-cols-2 row-cols-lg-4"><?php foreach ($related as $r): ?><div class="col"><?= product_card($r) ?></div><?php endforeach; ?></div></section><?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
