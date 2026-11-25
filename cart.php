<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Your cart';
$c = cart_summary();
include __DIR__ . '/includes/header.php';
?>
<div class="container py-4 py-lg-5">
  <h1 class="mb-4">Your cart</h1>
  <?php if (!$c['lines']): echo empty_state('fa-bag-shopping', 'Your cart is empty', 'Discover handmade pieces from Kenyan creators.', 'Start shopping', 'products.php'); else: ?>
  <div class="row g-4">
    <div class="col-lg-8"><div class="panel">
      <?php foreach ($c['lines'] as $l): ?>
        <div class="cart-line">
          <a href="<?= url('product.php?id=' . (int)$l['id']) ?>"><img src="<?= e(upload_url('products', $l['image'])) ?>" alt=""></a>
          <div>
            <a class="fw-medium text-dark" href="<?= url('product.php?id=' . (int)$l['id']) ?>"><?= e($l['name']) ?></a>
            <div class="small text-muted">by <?= e($l['shop_name']) ?></div>
            <div class="small mt-1"><?= money($l['price']) ?> each</div>
            <?php if (!$l['purchasable']): ?><div class="small text-danger mt-1"><i class="fa-solid fa-circle-exclamation me-1"></i>No longer available — remove to continue.</div><?php endif; ?>
          </div>
          <div class="text-end">
            <div class="fw-semibold mb-2"><?= $l['purchasable'] ? money($l['line_total']) : '—' ?></div>
            <div class="d-flex gap-2 justify-content-end align-items-center">
              <form method="post" action="<?= url('cart_action.php') ?>" data-autosubmit><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="product_id" value="<?= (int)$l['id'] ?>">
                <div class="qty"><button type="button" data-step="down" aria-label="Decrease">−</button><input type="number" name="quantity" value="<?= (int)$l['quantity'] ?>" min="1" max="<?= max(1, (int)$l['stock']) ?>" aria-label="Quantity"><button type="button" data-step="up" aria-label="Increase">+</button></div></form>
              <form method="post" action="<?= url('cart_action.php') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$l['id'] ?>"><button class="icon-btn" style="background:var(--surface)" aria-label="Remove"><i class="fa-regular fa-trash-can"></i></button></form>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <a class="d-inline-block mt-3 small" href="<?= url('products.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>Continue shopping</a></div>
    <div class="col-lg-4"><div class="panel sticky-summary">
      <h3 class="mb-3">Order summary</h3>
      <?php foreach ($c['by_shop'] as $s): ?>
        <div class="small text-muted mt-2"><?= e($s['name']) ?></div>
        <div class="summary-row"><span>Items</span><span><?= money($s['sub']) ?></span></div>
        <div class="summary-row"><span>Delivery</span><span><?= $s['ship'] > 0 ? money($s['ship']) : 'Free' ?></span></div>
      <?php endforeach; ?>
      <div class="summary-row mt-2"><span>Subtotal</span><span><?= money($c['subtotal']) ?></span></div>
      <div class="summary-row"><span>Shipping</span><span><?= money($c['shipping']) ?></span></div>
      <div class="summary-row total"><span>Total</span><span><?= money($c['total']) ?></span></div>
      <p class="small text-muted mt-2 mb-3">Each creator ships their own items, so delivery is charged per seller.</p>
      <?php if ($c['subtotal'] > 0): ?>
        <a class="btn btn-brand w-100 btn-lg" href="<?= url('checkout.php') ?>">Checkout</a>
      <?php else: ?><button class="btn btn-brand w-100 btn-lg" disabled>Nothing to check out</button><?php endif; ?>
    </div></div>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
