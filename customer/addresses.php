<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$errors = []; $edit = null;

if (is_post()) {
    $a = post('action'); $aid = (int)post('id');
    if ($a === 'delete') { q('DELETE FROM shipping_addresses WHERE id = ? AND user_id = ?', [$aid, $u['id']]); flash('success', 'Address removed.'); redirect('customer/addresses.php'); }
    if ($a === 'default') { q('UPDATE shipping_addresses SET is_default = (id = ?) WHERE user_id = ?', [$aid, $u['id']]); flash('success', 'Default address updated.'); redirect('customer/addresses.php'); }
    if ($a === 'save') {
        $d = ['label' => post('label', 'Home'), 'recipient' => post('recipient'), 'phone' => post('phone'), 'county' => post('county'), 'town' => post('town'), 'address' => post('address')];
        if (strlen($d['recipient']) < 2) $errors['recipient'] = 'Required.';
        if (!validate_phone($d['phone'])) $errors['phone'] = 'Enter a valid phone.';
        if (!in_array($d['county'], kenya_counties(), true)) $errors['county'] = 'Select a county.';
        if (strlen($d['town']) < 2) $errors['town'] = 'Required.';
        if (strlen($d['address']) < 5) $errors['address'] = 'Required.';
        if (!$errors) {
            $d['label'] = mb_substr($d['label'] ?: 'Home', 0, 40);
            if ($aid && val('SELECT id FROM shipping_addresses WHERE id = ? AND user_id = ?', [$aid, $u['id']])) {
                q('UPDATE shipping_addresses SET label=?, recipient=?, phone=?, county=?, town=?, address=? WHERE id = ? AND user_id = ?', [...array_values($d), $aid, $u['id']]);
            } else {
                $first = !val('SELECT COUNT(*) FROM shipping_addresses WHERE user_id = ?', [$u['id']]);
                q('INSERT INTO shipping_addresses (user_id, label, recipient, phone, county, town, address, is_default) VALUES (?,?,?,?,?,?,?,?)', [$u['id'], ...array_values($d), $first ? 1 : 0]);
            }
            flash('success', 'Address saved.'); redirect('customer/addresses.php');
        }
        $edit = $d + ['id' => $aid];
    }
}
if (!$edit && ($eid = (int)get('edit'))) $edit = row('SELECT * FROM shipping_addresses WHERE id = ? AND user_id = ?', [$eid, $u['id']]);
$list = rows('SELECT * FROM shipping_addresses WHERE user_id = ? ORDER BY is_default DESC, id', [$u['id']]);
$inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
account_start('addresses', 'Addresses');
?>
<div class="page-actions"><h1>Shipping addresses</h1></div>
<div class="row g-4">
  <div class="col-xl-6">
    <?php if ($list): foreach ($list as $a): ?>
      <div class="panel mb-3"><div class="d-flex justify-content-between"><div><strong><?= e($a['label']) ?></strong> <?= $a['is_default'] ? '<span class="badge bg-success ms-1">Default</span>' : '' ?></div>
        <div class="d-flex gap-1"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int)$a['id'] ?>">Edit</a><?= confirm_button(url('customer/addresses.php'), ['action' => 'delete', 'id' => $a['id']], 'Delete', 'Delete this address?', 'btn-outline-danger btn-sm') ?></div></div>
        <div class="small text-muted mt-2"><?= e($a['recipient']) ?> · <?= e($a['phone']) ?><br><?= e($a['address']) ?>, <?= e($a['town']) ?>, <?= e($a['county']) ?></div>
        <?php if (!$a['is_default']): ?><form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="default"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-link btn-sm p-0">Make default</button></form><?php endif; ?></div>
    <?php endforeach; else: echo empty_state('fa-location-dot', 'No saved addresses', 'Add one to speed up checkout.'); endif; ?>
  </div>
  <div class="col-xl-6"><form method="post" class="card-form" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <h3 class="mb-3"><?= $edit ? 'Edit address' : 'Add new address' ?></h3>
    <div class="row g-3">
      <div class="col-md-5"><label class="form-label">Label</label><input class="form-control" name="label" value="<?= e($edit['label'] ?? 'Home') ?>" placeholder="Home, Office…"></div>
      <div class="col-md-7"><label class="form-label">Recipient</label><input class="form-control<?= $inv('recipient') ?>" name="recipient" value="<?= e($edit['recipient'] ?? $u['full_name']) ?>"><?= field_error($errors, 'recipient') ?></div>
      <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control<?= $inv('phone') ?>" name="phone" value="<?= e($edit['phone'] ?? $u['phone']) ?>"><?= field_error($errors, 'phone') ?></div>
      <div class="col-md-6"><label class="form-label">County</label><select class="form-select<?= $inv('county') ?>" name="county"><?= county_options($edit['county'] ?? '') ?></select><?= field_error($errors, 'county') ?></div>
      <div class="col-md-6"><label class="form-label">Town / area</label><input class="form-control<?= $inv('town') ?>" name="town" value="<?= e($edit['town'] ?? '') ?>"><?= field_error($errors, 'town') ?></div>
      <div class="col-md-6"><label class="form-label">Street / building</label><input class="form-control<?= $inv('address') ?>" name="address" value="<?= e($edit['address'] ?? '') ?>"><?= field_error($errors, 'address') ?></div>
      <div class="col-12"><button class="btn btn-brand" type="submit">Save address</button> <?php if ($edit): ?><a class="btn btn-ghost" href="<?= url('customer/addresses.php') ?>">Cancel</a><?php endif; ?></div>
    </div></form></div>
</div>
<?php account_end(); ?>
