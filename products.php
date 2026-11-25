<?php
require_once __DIR__ . '/includes/bootstrap.php';
$navActive = 'shop';
$cats = rows('SELECT id, name, slug FROM categories ORDER BY id');
$q = get('q'); $catSlug = get('category'); $sort = get('sort', 'newest');
$min = get('min') !== '' ? max(0, (float)get('min')) : null; $max = get('max') !== '' ? max(0, (float)get('max')) : null;

$where = [PUBLIC_WHERE]; $params = [];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$currentCat = null;
if ($catSlug !== '') { $currentCat = row('SELECT * FROM categories WHERE slug = ?', [$catSlug]); if ($currentCat) { $where[] = 'p.category_id = ?'; $params[] = $currentCat['id']; } }
if ($min !== null) { $where[] = 'p.price >= ?'; $params[] = $min; }
if ($max !== null) { $where[] = 'p.price <= ?'; $params[] = $max; }
$order = ['newest' => 'p.created_at DESC', 'price_asc' => 'p.price ASC', 'price_desc' => 'p.price DESC', 'name' => 'p.name ASC'][$sort] ?? 'p.created_at DESC';
$W = implode(' AND ', $where);

$total = (int)val('SELECT COUNT(*) FROM products p JOIN seller_shops s ON s.id = p.shop_id WHERE ' . $W, $params);
$pg = paginate($total, 12, (int)get('page', '1'));
$products = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . " WHERE $W ORDER BY $order LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

$pageTitle = $currentCat ? $currentCat['name'] : ($q !== '' ? "Search: $q" : 'Shop all');
include __DIR__ . '/includes/header.php';
function qs(array $over): string { return e(http_build_query(array_filter(array_merge($_GET, $over, ['page' => null]), fn($v) => $v !== null && $v !== ''))); }
?>
<div class="container">
  <div class="page-head">
    <span class="eyebrow"><?= $currentCat ? 'Category' : 'Marketplace' ?></span>
    <h1><?= e($currentCat['name'] ?? ($q !== '' ? 'Results for “' . $q . '”' : 'Shop all creations')) ?></h1>
    <p><?= e($currentCat['description'] ?? 'Original work from independent Kenyan creators.') ?></p>
  </div>

  <div class="chip-row mb-4">
    <a class="chip <?= !$currentCat ? 'active' : '' ?>" href="?<?= qs(['category' => null]) ?>">All</a>
    <?php foreach ($cats as $c): ?><a class="chip <?= $currentCat && $currentCat['id'] == $c['id'] ? 'active' : '' ?>" href="?<?= qs(['category' => $c['slug']]) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
  </div>

  <form class="filter-bar row g-2 align-items-end mb-4" method="get">
    <?php if ($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
    <div class="col-12 col-md-4"><label class="form-label small">Search</label><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Product name or keyword"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Min price (KES)</label><input class="form-control" type="number" min="0" name="min" value="<?= e(get('min')) ?>" placeholder="0"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Max price (KES)</label><input class="form-control" type="number" min="0" name="max" value="<?= e(get('max')) ?>" placeholder="Any"></div>
    <div class="col-8 col-md-2"><label class="form-label small">Sort by</label>
      <select class="form-select" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $k => $l): ?><option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="col-4 col-md-2 d-grid"><button class="btn btn-brand" type="submit">Apply</button></div>
  </form>

  <p class="text-muted small mb-3"><?= $total ?> <?= $total === 1 ? 'product' : 'products' ?> found</p>
  <?php if ($products): ?>
    <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4"><?php foreach ($products as $p): ?><div class="col"><?= product_card($p) ?></div><?php endforeach; ?></div>
    <?= pager($pg) ?>
  <?php else: echo empty_state('fa-magnifying-glass', 'No products match your search', 'Try removing a filter or searching for something else.', 'Clear filters', 'products.php'); endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
