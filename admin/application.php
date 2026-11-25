<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();
$id = (int)get('id', post('id'));
$a = row('SELECT * FROM seller_applications WHERE id = ?', [$id]);
if (!$a) abort(404, 'Application not found.');

if (is_post()) {
    $act = post('action'); $note = mb_substr(post('note'), 0, 500);
    if ($act === 'approve') {
        $pdo = db(); $pdo->beginTransaction();
        try {
            q("UPDATE seller_applications SET status='approved', admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$note ?: null, $admin['id'], $id]);
            q("UPDATE users SET status='active' WHERE id=? AND role='seller'", [$a['user_id']]);
            if (!val('SELECT id FROM seller_shops WHERE user_id = ?', [$a['user_id']])) {
                q("INSERT INTO seller_shops (user_id, name, slug, description, location, phone, email, status) VALUES (?,?,?,?,?,?,?, 'active')",
                  [$a['user_id'], $a['brand_name'], unique_slug('seller_shops', $a['brand_name']), $a['description'], $a['county'], $a['phone'], $a['email']]);
            } else q("UPDATE seller_shops SET status='active' WHERE user_id = ?", [$a['user_id']]);
            $pdo->commit();
        } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
        notify((int)$a['user_id'], 'Application approved 🎉', 'Your shop ' . $a['brand_name'] . ' is live. Open your seller dashboard to add products.', 'seller/index.php');
        flash('success', 'Application approved. The seller account is active and the shop has been created.');
    } elseif ($act === 'reject') {
        if ($note === '') { flash('error', 'Please add a short note explaining the decision.'); redirect('admin/application.php?id=' . $id); }
        q("UPDATE seller_applications SET status='rejected', admin_note=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?", [$note, $admin['id'], $id]);
        q("UPDATE users SET status='rejected' WHERE id=? AND role='seller'", [$a['user_id']]);
        notify((int)$a['user_id'], 'Application update', 'Your seller application was not approved. ' . $note, 'seller/status.php');
        flash('success', 'Application rejected.');
    }
    redirect('admin/application.php?id=' . $id);
}
$shop = row('SELECT * FROM seller_shops WHERE user_id = ?', [$a['user_id']]);
$photos = json_decode((string)$a['portfolio'], true) ?: [];
$dash = 'admin'; $active = 'applications'; $pageTitle = 'Application';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><div><a class="small" href="<?= url('admin/applications.php') ?>"><i class="fa-solid fa-arrow-left me-1"></i>All applications</a><h1 class="mt-1"><?= e($a['brand_name']) ?></h1></div><?= status_badge($a['status']) ?></div>
<div class="row g-4">
  <div class="col-xl-8">
    <div class="dash-card mb-4"><h3>Applicant</h3><dl class="detail-list">
      <dt>Full name</dt><dd><?= e($a['full_name']) ?></dd><dt>Email</dt><dd><?= e($a['email']) ?></dd><dt>Phone</dt><dd><?= e($a['phone']) ?></dd><dt>County</dt><dd><?= e($a['county']) ?></dd>
      <dt>Type of work</dt><dd><?= e(creative_types()[$a['creative_type']] ?? '') ?></dd><dt>Submitted</dt><dd><?= dt($a['created_at']) ?></dd>
      <dt>Description</dt><dd style="white-space:pre-line"><?= e($a['description']) ?></dd><dt>Why Sana E-Shop</dt><dd style="white-space:pre-line"><?= e($a['motivation']) ?></dd>
      <?php if ($a['admin_note']): ?><dt>Reviewer note</dt><dd><?= e($a['admin_note']) ?></dd><?php endif; ?></dl></div>
    <div class="dash-card"><h3>Portfolio photographs (<?= count($photos) ?>)</h3>
      <?php if ($photos): ?><div class="row g-3"><?php foreach ($photos as $ph): ?><div class="col-6 col-md-4"><a href="<?= e(upload_url('applications', $ph)) ?>" target="_blank"><img class="w-100 rounded" style="aspect-ratio:1;object-fit:cover" src="<?= e(upload_url('applications', $ph)) ?>" alt="Portfolio"></a></div><?php endforeach; ?></div>
      <?php else: ?><p class="text-muted small mb-0">The applicant did not upload any photographs.</p><?php endif; ?></div>
  </div>
  <div class="col-xl-4"><div class="dash-card"><h3>Decision</h3>
    <?php if ($a['status'] === 'approved'): ?><p class="small">Approved <?= dt($a['reviewed_at']) ?>. Shop: <a href="<?= url('shop.php?slug=' . urlencode($shop['slug'] ?? '')) ?>" target="_blank"><?= e($shop['name'] ?? '') ?></a></p>
      <a class="btn btn-ghost btn-sm" href="<?= url('admin/sellers.php') ?>">Manage sellers</a>
    <?php else: ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <label class="form-label">Note to applicant <span class="text-muted fw-normal">(required to reject)</span></label>
        <textarea class="form-control mb-3" name="note" maxlength="500" style="min-height:90px" placeholder="Optional for approval, required for rejection"></textarea>
        <div class="d-grid gap-2"><button class="btn btn-brand" name="action" value="approve"><i class="fa-solid fa-check me-1"></i>Approve &amp; create shop</button>
          <?php if ($a['status'] === 'pending'): ?><button class="btn btn-outline-danger" name="action" value="reject" formnovalidate><i class="fa-solid fa-xmark me-1"></i>Reject</button><?php endif; ?></div></form>
    <?php endif; ?></div></div>
</div>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
