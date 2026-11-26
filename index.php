<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = null; $navActive = 'home';

$cats = rows('SELECT c.*, (SELECT COUNT(*) FROM products p JOIN seller_shops s ON s.id=p.shop_id WHERE p.category_id=c.id AND ' . PUBLIC_WHERE . ') AS n FROM categories c ORDER BY c.id');
$featured = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . ' WHERE ' . PUBLIC_WHERE . ' AND p.is_featured = 1 ORDER BY p.updated_at DESC LIMIT 8');
$recent = rows('SELECT ' . PRODUCT_COLS . ' ' . PRODUCT_FROM . ' WHERE ' . PUBLIC_WHERE . ' ORDER BY p.created_at DESC LIMIT 8');
$shops = rows("SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.shop_id=s.id AND p.status='approved' AND p.is_available=1) AS n FROM seller_shops s WHERE s.status='active' ORDER BY s.created_at DESC LIMIT 3");
$stats = [
    'creators' => (int)val("SELECT COUNT(*) FROM seller_shops WHERE status='active'"),
    'products' => (int)val("SELECT COUNT(*) FROM products p JOIN seller_shops s ON s.id=p.shop_id WHERE " . PUBLIC_WHERE),
    'counties' => (int)val("SELECT COUNT(DISTINCT location) FROM seller_shops WHERE status='active'"),
];
$hero = array_slice($featured ?: $recent, 0, 3);
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="eyebrow">Kenyan creators · Worldwide delivery</span>
        <h1>Discover Kenyan <em>Creativity.</em><br>Shop without borders.</h1>
        <p class="hero__lead">Handmade fashion, original paintings, hand-carved wood, beadwork and music — bought directly from the artists who made them.</p>
        <form class="nav-search mt-4" style="max-width:460px" action="<?= url('products.php') ?>" method="get" role="search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" name="q" placeholder="Try “Maasai necklace” or “Kitenge dress”" aria-label="Search" style="padding:.85rem 1.2rem .85rem 2.6rem;background:var(--white);border-color:var(--border)">
        </form>
        <div class="hero__ctas">
          <a class="btn btn-brand btn-lg" href="<?= url('products.php') ?>">Shop now</a>
          <a class="btn btn-ghost btn-lg" href="<?= url('become-seller.php') ?>">Become a seller</a>
        </div>
        <div class="hero__stats">
          <div><strong><?= $stats['creators'] ?>+</strong><span>Creator shops</span></div>
          <div><strong><?= $stats['products'] ?>+</strong><span>Original products</span></div>
          <div><strong><?= max($stats['counties'], 1) ?></strong><span>Counties represented</span></div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="hero__collage">
          <?php foreach ($hero as $i => $h): ?>
            <a href="<?= url('product.php?id=' . (int)$h['id']) ?>"><img src="<?= e(upload_url('products', $h['image'])) ?>" alt="<?= e($h['name']) ?>"<?= $i === 0 ? '' : ' loading="lazy"' ?>><span class="cap"><?= e($h['name']) ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<div class="kente"></div>

<section class="section">
  <div class="container">
    <div class="section-head"><div><span class="eyebrow">Browse</span><h2>Shop by category</h2></div><a class="link-arrow" href="<?= url('products.php') ?>">All products <i class="fa-solid fa-arrow-right"></i></a></div>
    <div class="row g-3 row-cols-2 row-cols-md-4 row-cols-xl-7">
      <?php foreach ($cats as $c): ?>
        <div class="col"><a class="cat-tile" href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>"><img loading="lazy" src="<?= e(upload_url('products', $c['image'])) ?>" alt=""><span><?= e($c['name']) ?><small><?= (int)$c['n'] ?> items</small></span></a></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="section-head"><div><span class="eyebrow">Curated</span><h2>Featured pieces</h2></div><a class="link-arrow" href="<?= url('products.php') ?>">View all <i class="fa-solid fa-arrow-right"></i></a></div>
    <?php if ($featured): ?>
      <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4"><?php foreach ($featured as $p): ?><div class="col"><?= product_card($p) ?></div><?php endforeach; ?></div>
    <?php else: echo empty_state('fa-star', 'No featured products yet', 'Check back soon for hand-picked creations.'); endif; ?>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="promo"><img class="promo__img" src="<?= e(upload_url('products', 'demo-beadwork.svg')) ?>" alt="">
      <div class="promo__inner" style="max-width:640px">
        <span class="eyebrow">For creators</span>
        <h2 class="mt-2 mb-3" style="font-size:clamp(1.8rem,3.5vw,2.75rem)">Turn your craft into a business.</h2>
        <p class="mb-4" style="opacity:.9">Open your own shop on Sana E-Shop. Reach customers across Kenya and beyond, manage orders from one dashboard and keep control of your pricing and delivery.</p>
        <a class="btn btn-light-ivory btn-lg" href="<?= url('become-seller.php') ?>">Apply to sell <i class="fa-solid fa-arrow-right ms-1"></i></a>
      </div>
    </div>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="panel d-flex flex-column flex-md-row align-items-md-center gap-4 p-4 p-lg-5" style="background:var(--forest-100)">
      <div class="text-forest" style="font-size:2.6rem"><i class="fa-solid fa-motorcycle"></i></div>
      <div class="flex-grow-1">
        <span class="eyebrow">For riders</span>
        <h2 class="mt-1 mb-2" style="font-size:clamp(1.5rem,3vw,2.2rem)">Ride with Sanaa. Deliver and earn.</h2>
        <p class="text-muted mb-0">Do you have a motorbike, bicycle or van? Apply to become a delivery rider. Customers in your county can choose you at checkout, and top riders get a Recommended badge.</p>
      </div>
      <a class="btn btn-brand btn-lg text-nowrap" href="<?= url('become-rider.php') ?>">Become a rider <i class="fa-solid fa-arrow-right ms-1"></i></a>
    </div>
  </div>
</section>

<?php if ($shops): ?>
<section class="section pt-0">
  <div class="container">
    <div class="section-head"><div><span class="eyebrow">Meet the makers</span><h2>Featured Kenyan creators</h2></div><a class="link-arrow" href="<?= url('creators.php') ?>">All creators <i class="fa-solid fa-arrow-right"></i></a></div>
    <div class="row g-4"><?php foreach ($shops as $s): ?>
      <div class="col-md-6 col-lg-4"><a class="creator-card" href="<?= url('shop.php?slug=' . urlencode($s['slug'])) ?>">
        <div class="creator-card__banner" style="background-image:url('<?= e($s['banner'] ? upload_url('shops', $s['banner']) : asset('img/pattern.svg')) ?>')"></div>
        <img class="creator-card__logo" src="<?= e(upload_url('shops', $s['logo'])) ?>" alt="">
        <div class="creator-card__body"><h3><?= e($s['name']) ?></h3><small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i><?= e($s['location']) ?> · <?= (int)$s['n'] ?> products</small><p><?= e($s['description']) ?></p></div>
      </a></div>
    <?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<section class="section pt-0">
  <div class="container">
    <div class="section-head"><div><span class="eyebrow">Just in</span><h2>Recently added</h2></div><a class="link-arrow" href="<?= url('products.php?sort=newest') ?>">See what's new <i class="fa-solid fa-arrow-right"></i></a></div>
    <?php if ($recent): ?>
      <div class="row g-4 row-cols-2 row-cols-md-3 row-cols-lg-4"><?php foreach ($recent as $p): ?><div class="col"><?= product_card($p) ?></div><?php endforeach; ?></div>
    <?php else: echo empty_state('fa-box-open', 'Nothing here yet', 'New products will appear as sellers add them.'); endif; ?>
  </div>
</section>

<section class="section pt-0">
  <div class="container">
    <div class="promo promo--terracotta"><div class="promo__inner text-center">
      <span class="eyebrow">Made in Kenya</span>
      <h2 class="my-2" style="font-size:clamp(1.6rem,3vw,2.4rem)">Every purchase supports an independent artist.</h2>
      <p class="mb-4 mx-auto" style="max-width:34rem;opacity:.95">Pay on delivery or by M-Pesa. Sellers dispatch directly to you — track every step from your account.</p>
      <a class="btn btn-light-ivory" href="<?= url('products.php') ?>">Start exploring</a>
    </div></div>
    <div class="trust mt-5">
      <div><i class="fa-solid fa-hand-holding-heart"></i><p class="mb-0"><strong>Direct from artists</strong><span>No middlemen, fair prices.</span></p></div>
      <div><i class="fa-solid fa-truck-fast"></i><p class="mb-0"><strong>Delivery across Kenya</strong><span>Sellers use trusted couriers.</span></p></div>
      <div><i class="fa-solid fa-mobile-screen-button"></i><p class="mb-0"><strong>Pay your way</strong><span>M-Pesa or cash on delivery.</span></p></div>
      <div><i class="fa-solid fa-shield-halved"></i><p class="mb-0"><strong>Verified sellers</strong><span>Every creator is reviewed.</span></p></div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
