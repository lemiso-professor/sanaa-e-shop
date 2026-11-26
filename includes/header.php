<?php
/** Public site header. Set $pageTitle (and optionally $navActive, $bodyClass) before including. */
$user = current_user();
$navCats = rows('SELECT name, slug FROM categories ORDER BY name');
$navActive = $navActive ?? '';
$cartN = cart_count();
$notifN = $user ? unread_notifications() : 0;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($pageTitle) ? $pageTitle . ' · ' . APP_NAME : APP_NAME . ' · ' . APP_TAGLINE) ?></title>
<meta name="description" content="<?= e(APP_TAGLINE) ?> Buy fashion, art, wood carvings, beadwork and music from Kenyan creators.">
<meta name="theme-color" content="#194C3B">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="<?= asset('css/style.css') ?>?v=5" rel="stylesheet">
</head>
<body class="<?= e($bodyClass ?? '') ?>" data-base="<?= e(BASE_PATH) ?>" data-csrf="<?= e(csrf_token()) ?>">
<div class="announce">Free delivery on orders over <?= e(money(setting('free_shipping_threshold', '5000'))) ?> from a single creator · Pay on delivery or M-Pesa</div>
<header class="site-nav">
  <nav class="navbar navbar-expand-lg">
    <div class="container">
      <a class="brand" href="<?= url('index.php') ?>" aria-label="<?= e(APP_NAME) ?>">
        <span class="brand__mark"><svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><rect width="32" height="32" rx="9" fill="#194C3B"/><path d="M21.5 11.2c-1.2-1.7-3-2.4-5.2-2.4-3 0-5 1.5-5 3.8 0 2.4 2 3.2 4.9 4 2.3.6 3.1 1 3.1 2 0 1.1-1.1 1.8-2.8 1.8-1.8 0-3.2-.8-4.2-2.2L10 20c1.4 1.9 3.6 3 6.3 3 3.3 0 5.6-1.7 5.6-4.2 0-2.5-1.9-3.4-5-4.2-2.2-.6-3-.9-3-1.8 0-.9.9-1.5 2.2-1.5 1.3 0 2.4.5 3.2 1.6z" fill="#F5F3ED"/><circle cx="24.5" cy="7.5" r="2.3" fill="#C47755"/></svg></span>
        <span class="brand__text">Sana <em>E-Shop</em></span>
      </a>
      <div class="nav-icons d-lg-none">
        <a class="icon-link" href="<?= url('cart.php') ?>" aria-label="Cart"><i class="fa-solid fa-bag-shopping"></i><span class="count-badge" data-cart-count <?= $cartN ? '' : 'hidden' ?>><?= $cartN ?></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#navDrawer" aria-label="Menu"><i class="fa-solid fa-bars-staggered"></i></button>
      </div>
      <div class="offcanvas offcanvas-end nav-drawer" tabindex="-1" id="navDrawer">
        <div class="offcanvas-header"><span class="brand__text">Menu</span><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div>
        <div class="offcanvas-body align-items-lg-center">
          <ul class="navbar-nav me-lg-auto ms-lg-4">
            <li class="nav-item"><a class="nav-link <?= $navActive === 'shop' ? 'active' : '' ?>" href="<?= url('products.php') ?>">Shop</a></li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= $navActive === 'cats' ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">Categories</a>
              <ul class="dropdown-menu">
                <?php foreach ($navCats as $navCat): ?><li><a class="dropdown-item" href="<?= url('products.php?category=' . urlencode($navCat['slug'])) ?>"><?= e($navCat['name']) ?></a></li><?php endforeach; ?>
              </ul>
            </li>
            <li class="nav-item"><a class="nav-link <?= $navActive === 'creators' ? 'active' : '' ?>" href="<?= url('creators.php') ?>">Creators</a></li>
            <li class="nav-item"><a class="nav-link <?= $navActive === 'sell' ? 'active' : '' ?>" href="<?= url('become-seller.php') ?>">Sell on Sana</a></li>
            <li class="nav-item d-lg-none d-xl-block"><a class="nav-link <?= $navActive === 'ride' ? 'active' : '' ?>" href="<?= url('become-rider.php') ?>">Ride with Sanaa</a></li>
          </ul>
          <form class="nav-search" action="<?= url('products.php') ?>" method="get" role="search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" placeholder="Search beadwork, paintings, fashion…" aria-label="Search products" value="<?= e(get('q')) ?>">
          </form>
          <div class="nav-icons ms-lg-3 mt-3 mt-lg-0">
            <?php if ($user && $user['role'] === 'customer'): ?>
              <a class="icon-link" href="<?= url('customer/wishlist.php') ?>" aria-label="Wishlist"><i class="fa-regular fa-heart"></i></a>
            <?php endif; ?>
            <a class="icon-link d-none d-lg-inline-flex" href="<?= url('cart.php') ?>" aria-label="Cart"><i class="fa-solid fa-bag-shopping"></i><span class="count-badge" data-cart-count <?= $cartN ? '' : 'hidden' ?>><?= $cartN ?></span></a>
            <?php if ($user): ?>
              <div class="dropdown">
                <a class="avatar-btn" href="#" data-bs-toggle="dropdown" aria-label="Account"><?= e(strtoupper(mb_substr($user['full_name'], 0, 1))) ?><?php if ($notifN): ?><span class="dot"></span><?php endif; ?></a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li class="dropdown-header"><?= e($user['full_name']) ?><br><small class="text-muted"><?= e(ucfirst($user['role'])) ?></small></li>
                  <li><a class="dropdown-item" href="<?= url(home_for($user)) ?>"><i class="fa-solid fa-gauge me-2"></i><?= $user['role'] === 'customer' ? 'My account' : 'Dashboard' ?></a></li>
                  <?php if ($user['role'] === 'customer'): ?><li><a class="dropdown-item" href="<?= url('customer/orders.php') ?>"><i class="fa-solid fa-box me-2"></i>My orders</a></li><li><a class="dropdown-item" href="<?= url(current_rider() ? 'rider/index.php' : 'become-rider.php') ?>"><i class="fa-solid fa-motorcycle me-2"></i><?= current_rider() ? 'Rider dashboard' : 'Become a rider' ?></a></li><?php endif; ?>
                  <li><a class="dropdown-item" href="<?= url('notifications.php') ?>"><i class="fa-regular fa-bell me-2"></i>Notifications <?= $notifN ? '<span class="badge bg-terracotta ms-1">' . $notifN . '</span>' : '' ?></a></li>
                  <li><hr class="dropdown-divider"></li>
                  <li><form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="dropdown-item" type="submit"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i>Log out</button></form></li>
                </ul>
              </div>
            <?php else: ?>
              <a class="btn btn-ghost btn-sm" href="<?= url('login.php') ?>">Log in</a>
              <a class="btn btn-brand btn-sm" href="<?= url('register.php') ?>">Sign up</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </nav>
</header>
<main id="main">
<?php if (empty($noFlash)): ?><div class="container flash-wrap"><?php render_flash(); ?></div><?php endif; ?>
