<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_customer();
$c = cart_summary();
if ($c['subtotal'] <= 0) { flash('warning', 'Your cart is empty.'); redirect('cart.php'); }
if (array_filter($c['lines'], fn($l) => !$l['purchasable'])) { flash('warning', 'Please remove unavailable items from your cart first.'); redirect('cart.php'); }

$addresses = rows('SELECT * FROM shipping_addresses WHERE user_id = ? ORDER BY is_default DESC, id', [$u['id']]);
$def = $addresses[0] ?? null;
$errors = [];
$v = ['name' => $u['full_name'], 'phone' => $u['phone'], 'email' => $u['email'], 'county' => $def['county'] ?? '', 'town' => $def['town'] ?? '', 'address' => $def['address'] ?? '', 'notes' => '', 'payment_method' => 'mpesa', 'delivery' => 'std'];
if ($def) { $v['name'] = $def['recipient']; $v['phone'] = $def['phone']; }

if (is_post()) {
    foreach (array_keys($v) as $k) $v[$k] = post($k, $v[$k]);
    if (strlen($v['name']) < 2) $errors['name'] = 'Please enter your full name.';
    if (!validate_phone($v['phone'])) $errors['phone'] = 'Enter a valid phone number, e.g. 0712 345 678.';
    if (!validate_email($v['email'])) $errors['email'] = 'Enter a valid email address.';
    if (!in_array($v['county'], kenya_counties(), true)) $errors['county'] = 'Please select a county.';
    if (strlen($v['town']) < 2) $errors['town'] = 'Please enter your town or area.';
    if (strlen($v['address']) < 5) $errors['address'] = 'Please enter a delivery address.';
    if (!in_array($v['payment_method'], ['cod', 'mpesa'], true)) $errors['payment_method'] = 'Choose a payment method.';
    if ($dvErr = resolve_delivery($v['delivery'], $v['county'])['error']) $errors['delivery'] = $dvErr;
    $v['notes'] = mb_substr($v['notes'], 0, 500);
    if (!$errors) {
        [$orderId, $err] = place_order($u, $v);
        if ($err) { flash('error', $err); redirect('cart.php'); }
        if (post('save_address') === '1' && !$addresses) {
            q('INSERT INTO shipping_addresses (user_id, label, recipient, phone, county, town, address, is_default) VALUES (?,?,?,?,?,?,?,1)', [$u['id'], 'Home', $v['name'], $v['phone'], $v['county'], $v['town'], $v['address']]);
        }
        flash('success', 'Order placed successfully. Thank you for supporting Kenyan creators!');
        redirect('customer/order.php?id=' . $orderId . '&placed=1');
    }
}
$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';
$couriers = courier_options(); $riders = riders_for_checkout((int)$u['id']); $nSellers = max(1, count($c['by_shop']));
$f = fn($k) => e($v[$k]);
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<div class="container py-4 py-lg-5">
  <div class="step-list mb-2"><span>Cart</span> › <b>Checkout</b> › <span>Confirmation</span></div>
  <h1 class="mb-4">Checkout</h1>
  <form method="post" class="row g-4" novalidate>
    <?= csrf_field() ?>
    <div class="col-lg-7">
      <div class="panel mb-4">
        <h3 class="mb-3">Delivery details</h3>
        <?php if ($addresses): ?><div class="mb-3"><label class="form-label">Use a saved address</label><select class="form-select" id="savedAddress"><option value="">Choose…</option>
          <?php foreach ($addresses as $a): ?><option data-name="<?= e($a['recipient']) ?>" data-phone="<?= e($a['phone']) ?>" data-county="<?= e($a['county']) ?>" data-town="<?= e($a['town']) ?>" data-address="<?= e($a['address']) ?>"><?= e($a['label'] . ' — ' . $a['town'] . ', ' . $a['county']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control<?= $inv('name') ?>" name="name" value="<?= $f('name') ?>" required><?= field_error($errors, 'name') ?></div>
          <div class="col-md-6"><label class="form-label">Phone number</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= $f('phone') ?>" placeholder="07XX XXX XXX" required><?= field_error($errors, 'phone') ?></div>
          <div class="col-12"><label class="form-label">Email</label><input class="form-control<?= $inv('email') ?>" type="email" name="email" value="<?= $f('email') ?>" required><?= field_error($errors, 'email') ?></div>
          <div class="col-md-6"><label class="form-label">County</label><select class="form-select<?= $inv('county') ?>" name="county" required><?= county_options($v['county']) ?></select><?= field_error($errors, 'county') ?></div>
          <div class="col-md-6"><label class="form-label">Town / area</label><input class="form-control<?= $inv('town') ?>" name="town" value="<?= $f('town') ?>" placeholder="e.g. Westlands" required><?= field_error($errors, 'town') ?></div>
          <div class="col-12"><label class="form-label">Delivery address</label><input class="form-control<?= $inv('address') ?>" name="address" value="<?= $f('address') ?>" placeholder="Building, street, landmark" required><?= field_error($errors, 'address') ?></div>
          <div class="col-12"><label class="form-label">Delivery instructions <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" name="notes" maxlength="500" placeholder="Gate code, preferred delivery time…"><?= $f('notes') ?></textarea></div>
          <?php if (!$addresses): ?><div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddr" checked><label class="form-check-label small" for="saveAddr">Save this address to my account</label></div></div><?php endif; ?>
        </div>
      </div>
      <div class="panel mb-4" id="deliveryPanel">
        <h3 class="mb-1">Delivery method</h3>
        <p class="small text-muted mb-3">Choose who delivers your order. Courier and rider fees are charged per seller parcel (<?= $nSellers ?> in this order).</p>
        <?= field_error($errors, 'delivery') ?>
        <div class="d-grid gap-2">
          <label class="pay-option"><input class="form-check-input mt-1" type="radio" name="delivery" value="std" data-ship="<?= (float)$c['shipping'] ?>" <?= $v['delivery'] === 'std' ? 'checked' : '' ?>><span><strong>Standard delivery</strong><span class="d-block small text-muted">Sana E-Shop standard rate &middot; <?= $c['shipping'] > 0 ? money($c['shipping']) : 'Free' ?></span></span></label>
        </div>
        <?php if ($couriers): ?>
        <h6 class="mt-4 mb-2"><i class="fa-solid fa-truck-fast me-1 text-terracotta"></i> Trusted courier companies</h6>
        <div class="d-grid gap-2">
          <?php foreach ($couriers as $o): ?>
          <label class="pay-option"><input class="form-check-input mt-1" type="radio" name="delivery" value="opt-<?= (int)$o['id'] ?>" data-ship="<?= (float)$o['fee'] * $nSellers ?>" <?= $v['delivery'] === 'opt-' . $o['id'] ? 'checked' : '' ?>>
            <span class="flex-grow-1"><strong><?= e($o['name']) ?></strong><span class="d-block small text-muted"><?= e($o['description']) ?><?= $o['eta'] ? ' &middot; ' . e($o['eta']) : '' ?></span></span>
            <span class="fw-semibold text-nowrap"><?= money($o['fee']) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <h6 class="mt-4 mb-1"><i class="fa-solid fa-motorcycle me-1 text-terracotta"></i> Sanaa riders</h6>
        <p class="small text-muted mb-2">Approved local riders in your county. Recommended riders have a proven delivery record.</p>
        <div class="d-grid gap-2" id="riderList">
          <?php foreach ($riders as $r): ?>
          <label class="pay-option" data-rider-county="<?= e($r['county']) ?>"><input class="form-check-input mt-1" type="radio" name="delivery" value="rider-<?= (int)$r['id'] ?>" data-ship="<?= (float)$r['fee'] * $nSellers ?>" <?= $v['delivery'] === 'rider-' . $r['id'] ? 'checked' : '' ?>>
            <span class="flex-grow-1"><strong><?= e($r['full_name']) ?></strong>
              <?php if ($r['recommended']): ?><span class="badge bg-success ms-1"><i class="fa-solid fa-thumbs-up me-1"></i>Recommended</span><?php endif; ?>
              <span class="d-block small text-muted"><?= e(RIDER_VEHICLES[$r['vehicle_type']] ?? '') ?> &middot; <?= e($r['town']) ?>, <?= e($r['county']) ?> &middot; <?= (int)$r['delivered'] ?> deliver<?= (int)$r['delivered'] === 1 ? 'y' : 'ies' ?> &middot; rider since <?= e(date('M Y', strtotime($r['created_at']))) ?></span>
              <?php if ($r['coverage']): ?><span class="d-block small text-muted">Covers: <?= e($r['coverage']) ?></span><?php endif; ?></span>
            <span class="fw-semibold text-nowrap"><?= money($r['fee']) ?></span></label>
          <?php endforeach; ?>
        </div>
        <p class="small text-muted mt-2 mb-0" id="noRiders" hidden>No riders are available in the selected county yet. Please choose standard delivery or a courier company.</p>
      </div>
      <div class="panel">
        <h3 class="mb-3">Payment method</h3>
        <?= field_error($errors, 'payment_method') ?>
        <div class="d-grid gap-2">
          <label class="pay-option"><input class="form-check-input mt-1" type="radio" name="payment_method" value="mpesa" <?= $v['payment_method'] === 'mpesa' ? 'checked' : '' ?>><span><strong>M-Pesa</strong><span class="d-block small text-muted">Send the total to Till <b><?= e(setting('mpesa_till')) ?></b> (<?= e(setting('mpesa_name')) ?>) after placing your order. An administrator confirms your payment manually.</span></span></label>
          <label class="pay-option"><input class="form-check-input mt-1" type="radio" name="payment_method" value="cod" <?= $v['payment_method'] === 'cod' ? 'checked' : '' ?>><span><strong>Cash on delivery</strong><span class="d-block small text-muted">Pay the courier when your items arrive.</span></span></label>
        </div>
      </div>
    </div>
    <div class="col-lg-5"><div class="panel sticky-summary">
      <h3 class="mb-3">Order summary</h3>
      <?php foreach ($c['lines'] as $l): ?>
        <div class="d-flex gap-3 align-items-center mb-3"><img class="thumb" src="<?= e(upload_url('products', $l['image'])) ?>" alt=""><div class="flex-grow-1 small"><div class="fw-medium"><?= e($l['name']) ?></div><span class="text-muted"><?= e($l['shop_name']) ?> · Qty <?= (int)$l['quantity'] ?></span></div><div class="small fw-medium"><?= money($l['line_total']) ?></div></div>
      <?php endforeach; ?>
      <hr>
      <div class="summary-row"><span>Subtotal</span><span><?= money($c['subtotal']) ?></span></div>
      <div class="summary-row"><span>Delivery (<?= count($c['by_shop']) ?> seller<?= count($c['by_shop']) > 1 ? 's' : '' ?>)</span><span id="shipAmt" data-std="<?= (float)$c['shipping'] ?>"><?= money($c['shipping']) ?></span></div>
      <div class="summary-row total"><span>Total</span><span id="totalAmt" data-sub="<?= (float)$c['subtotal'] ?>"><?= money($c['total']) ?></span></div>
      <button class="btn btn-brand btn-lg w-100 mt-3" type="submit">Place order</button>
      <p class="small text-muted mt-3 mb-0 text-center"><i class="fa-solid fa-lock me-1"></i>Stock is re-checked when you place the order.</p>
    </div></div>
  </form>
</div>
<script>
// Live delivery fee/total, and only show riders who serve the selected county.
(function () {
  const form = document.querySelector('form.row'); if (!form) return;
  const ship = document.getElementById('shipAmt'), total = document.getElementById('totalAmt');
  const sub = parseFloat(total.dataset.sub), county = form.querySelector('[name=county]'), none = document.getElementById('noRiders');
  const fmt = n => 'KES ' + Math.round(n).toLocaleString('en-US');
  function update() {
    const r = form.querySelector('input[name=delivery]:checked');
    const s = r ? parseFloat(r.dataset.ship) : parseFloat(ship.dataset.std);
    ship.textContent = s > 0 ? fmt(s) : 'Free'; total.textContent = fmt(sub + s);
  }
  function filterRiders() {
    let shown = 0;
    form.querySelectorAll('[data-rider-county]').forEach(l => {
      const match = l.dataset.riderCounty === county.value; l.hidden = !match; if (match) shown++;
      const i = l.querySelector('input'); if (!match && i.checked) form.querySelector('input[name=delivery][value=std]').checked = true;
    });
    if (none) none.hidden = shown > 0;
    update();
  }
  form.querySelectorAll('input[name=delivery]').forEach(r => r.addEventListener('change', update));
  county.addEventListener('change', filterRiders);
  const saved = document.getElementById('savedAddress'); if (saved) saved.addEventListener('change', () => setTimeout(filterRiders, 0));
  filterRiders();
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
