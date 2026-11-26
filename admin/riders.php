<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = require_admin();

if (is_post()) {
    $act = post('act'); $id = (int)post('id');
    if ($act === 'approve') {
        $a = row("SELECT * FROM rider_applications WHERE id = ? AND status = 'pending'", [$id]);
        if ($a) {
            $pdo = db(); $pdo->beginTransaction();
            try {
                q("UPDATE rider_applications SET status = 'approved', admin_note = NULL, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?", [$admin['id'], $id]);
                q('INSERT IGNORE INTO riders (user_id, phone, county, town, vehicle_type, plate, coverage, fee) VALUES (?,?,?,?,?,?,?,?)',
                  [$a['user_id'], $a['phone'], $a['county'], $a['town'], $a['vehicle_type'], $a['plate'], $a['coverage'], (float)setting('rider_fee', '250')]);
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            notify((int)$a['user_id'], 'Rider application approved', 'Welcome aboard! You can now receive delivery jobs.', 'rider/index.php');
            flash('success', $a['full_name'] . ' is now an approved rider.');
        }
    } elseif ($act === 'reject') {
        $a = row("SELECT * FROM rider_applications WHERE id = ? AND status = 'pending'", [$id]);
        $note = mb_substr(post('note'), 0, 500);
        if ($a) {
            q("UPDATE rider_applications SET status = 'rejected', admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?", [$note ?: null, $admin['id'], $id]);
            notify((int)$a['user_id'], 'Rider application update', 'Your rider application was not approved' . ($note ? ': ' . $note : '.'), 'become-rider.php');
            flash('success', 'Application rejected.');
        }
    } elseif ($act === 'recommend') {
        q('UPDATE riders SET is_recommended = 1 - is_recommended WHERE id = ?', [$id]); flash('success', 'Recommendation updated.');
    } elseif ($act === 'status') {
        $st = post('status') === 'suspended' ? 'suspended' : 'active';
        q('UPDATE riders SET status = ? WHERE id = ?', [$st, $id]); flash('success', 'Rider ' . ($st === 'active' ? 'reactivated' : 'suspended') . '.');
    } elseif ($act === 'fee') {
        $fee = post('fee');
        if (is_numeric($fee) && $fee >= 0 && $fee <= 100000) { q('UPDATE riders SET fee = ? WHERE id = ?', [$fee, $id]); flash('success', 'Rider fee updated.'); }
        else flash('error', 'Enter a valid fee.');
    }
    redirect('admin/riders.php');
}

$pending = rows("SELECT a.*, u.email FROM rider_applications a JOIN users u ON u.id = a.user_id WHERE a.status = 'pending' ORDER BY a.created_at");
$riders = rows("SELECT r.*, u.full_name, u.email,
                (SELECT COUNT(*) FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE o.rider_id = r.id AND so.status = 'delivered') AS delivered,
                (SELECT COUNT(*) FROM seller_orders so JOIN orders o ON o.id = so.order_id WHERE o.rider_id = r.id AND so.status IN ('accepted','processing','ready','dispatched')) AS active_jobs
                FROM riders r JOIN users u ON u.id = r.user_id ORDER BY r.status, delivered DESC, r.created_at");
$dash = 'admin'; $active = 'riders'; $pageTitle = 'Riders';
include __DIR__ . '/../includes/dash_header.php';
?>
<div class="page-actions"><h1>Riders</h1></div>

<h3 class="mb-3">Pending applications <?= $pending ? '<span class="badge bg-warning text-dark ms-1">' . count($pending) . '</span>' : '' ?></h3>
<?php if ($pending): foreach ($pending as $a): ?>
  <div class="dash-card mb-3">
    <div class="d-flex flex-wrap justify-content-between gap-2">
      <div><div class="fw-semibold fs-5"><?= e($a['full_name']) ?></div><div class="small text-muted"><?= e($a['email']) ?> &middot; <?= e($a['phone']) ?></div></div>
      <div class="text-md-end small text-muted">Applied <?= e(dt($a['created_at'], 'd M Y')) ?></div>
    </div>
    <dl class="detail-list mt-3" style="grid-template-columns:130px 1fr">
      <dt>Location</dt><dd><?= e($a['town']) ?>, <?= e($a['county']) ?></dd>
      <dt>Vehicle</dt><dd><?= e(RIDER_VEHICLES[$a['vehicle_type']] ?? '') ?><?= $a['plate'] ? ' &middot; ' . e($a['plate']) : '' ?></dd>
      <?php if ($a['coverage']): ?><dt>Covers</dt><dd><?= e($a['coverage']) ?></dd><?php endif; ?>
      <dt>Experience</dt><dd><?= nl2br(e($a['experience'])) ?></dd>
      <?php if ($a['motivation']): ?><dt>Notes</dt><dd><?= nl2br(e($a['motivation'])) ?></dd><?php endif; ?>
    </dl>
    <div class="d-flex flex-wrap gap-2 align-items-start border-top pt-3">
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="act" value="approve"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn btn-brand btn-sm"><i class="fa-solid fa-check me-1"></i>Approve rider</button></form>
      <form method="post" class="d-flex gap-2 flex-grow-1" style="max-width:520px" data-confirm="Reject this application?"><?= csrf_field() ?><input type="hidden" name="act" value="reject"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
        <input class="form-control form-control-sm" name="note" maxlength="500" placeholder="Reason (shown to the applicant)"><button class="btn btn-outline-danger btn-sm text-nowrap">Reject</button></form>
    </div>
  </div>
<?php endforeach; else: ?><p class="text-muted">No applications waiting for review.</p><?php endif; ?>

<h3 class="mt-5 mb-3">Approved riders</h3>
<?php if ($riders): ?><div class="table-wrap"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Rider</th><th>Area</th><th>Vehicle</th><th>Deliveries</th><th>Fee / parcel</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($riders as $r): $rec = rider_is_recommended($r); ?>
  <tr>
    <td><div class="fw-medium"><?= e($r['full_name']) ?> <?= $rec ? '<span class="badge bg-success"><i class="fa-solid fa-thumbs-up me-1"></i>Recommended</span>' : '' ?></div><div class="small text-muted"><?= e($r['phone']) ?></div></td>
    <td><?= e($r['town']) ?>, <?= e($r['county']) ?></td>
    <td><?= e(RIDER_VEHICLES[$r['vehicle_type']] ?? '') ?></td>
    <td><?= (int)$r['delivered'] ?> done<?= $r['active_jobs'] ? ' &middot; ' . (int)$r['active_jobs'] . ' active' : '' ?></td>
    <td><form method="post" class="d-flex gap-1" style="width:130px"><?= csrf_field() ?><input type="hidden" name="act" value="fee"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <input class="form-control form-control-sm" name="fee" value="<?= e((string)(int)$r['fee']) ?>" inputmode="numeric" aria-label="Fee"><button class="btn btn-ghost btn-sm" title="Save fee"><i class="fa-solid fa-check"></i></button></form></td>
    <td><?= status_badge($r['status']) ?><?= !$r['is_available'] && $r['status'] === 'active' ? ' <span class="badge bg-secondary">Off duty</span>' : '' ?></td>
    <td class="text-end text-nowrap">
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="act" value="recommend"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-ghost btn-sm" title="Toggle the Recommended badge"><i class="fa-<?= $r['is_recommended'] ? 'solid' : 'regular' ?> fa-thumbs-up"></i></button></form>
      <form method="post" class="d-inline" <?= $r['status'] === 'active' ? 'data-confirm="Suspend this rider? They will no longer appear at checkout."' : '' ?>><?= csrf_field() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="status" value="<?= $r['status'] === 'active' ? 'suspended' : 'active' ?>">
        <button class="btn btn-sm <?= $r['status'] === 'active' ? 'btn-outline-danger' : 'btn-brand' ?>"><?= $r['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button></form>
    </td>
  </tr>
<?php endforeach; ?></tbody></table></div></div>
<p class="small text-muted mt-2">Riders with <?= RIDER_RECOMMEND_AFTER ?> or more completed deliveries are recommended automatically. Use the thumbs-up to recommend a rider yourself.</p>
<?php else: echo empty_state('fa-motorcycle', 'No riders yet', 'Approved riders will appear here.'); endif; ?>
<?php include __DIR__ . '/../includes/dash_footer.php'; ?>
