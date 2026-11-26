<?php
/**
 * Dashboard layout (seller + admin + rider). Set before including:
 *   $dash = "admin" | "seller" | "rider";  $active = menu key;  $pageTitle = string
 */
$user = current_user();
$notifN = unread_notifications();
$menus = [
  'admin' => [
    ['index', 'Overview', 'fa-chart-pie', 'admin/index.php'],
    ['applications', 'Seller applications', 'fa-user-plus', 'admin/applications.php'],
    ['sellers', 'Sellers', 'fa-store', 'admin/sellers.php'],
    ['products', 'Products', 'fa-box-open', 'admin/products.php'],
    ['categories', 'Categories', 'fa-tags', 'admin/categories.php'],
    ['orders', 'Orders', 'fa-receipt', 'admin/orders.php'],
    ['payments', 'Payments', 'fa-credit-card', 'admin/payments.php'],
    ['riders', 'Riders', 'fa-motorcycle', 'admin/riders.php'],
    ['delivery', 'Delivery options', 'fa-truck-fast', 'admin/delivery.php'],
    ['customers', 'Customers', 'fa-users', 'admin/customers.php'],
    ['reports', 'Reports', 'fa-file-lines', 'admin/reports.php'],
    ['settings', 'Settings', 'fa-gear', 'admin/settings.php'],
  ],
  'seller' => [
    ['index', 'Overview', 'fa-chart-pie', 'seller/index.php'],
    ['products', 'My products', 'fa-box-open', 'seller/products.php'],
    ['product_form', 'Add product', 'fa-plus', 'seller/product_form.php'],
    ['orders', 'Orders', 'fa-receipt', 'seller/orders.php'],
    ['shop', 'Shop settings', 'fa-store', 'seller/shop.php'],
  ],
  'rider' => [
    ['index', 'My deliveries', 'fa-motorcycle', 'rider/index.php'],
    ['profile', 'My profile', 'fa-user-gear', 'rider/profile.php'],
  ],
][$dash];
$pendingApps = $dash === 'admin' ? (int)val("SELECT COUNT(*) FROM seller_applications WHERE status='pending'") : 0;
$pendingRiders = $dash === 'admin' ? (int)val("SELECT COUNT(*) FROM rider_applications WHERE status='pending'") : 0;
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e(APP_NAME) ?> <?= $dash === 'admin' ? 'Admin' : 'Seller' ?></title>
<meta name="robots" content="noindex">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="<?= asset('css/style.css') ?>?v=4" rel="stylesheet">
</head>
<body class="dash dash--<?= e($dash) ?>" data-base="<?= e(BASE_PATH) ?>" data-csrf="<?= e(csrf_token()) ?>">
<aside class="sidebar" id="sidebar">
  <a class="brand brand--light" href="<?= url($dash . '/index.php') ?>"><span class="brand__text">Sana <em>E-Shop</em></span></a>
  <div class="sidebar__role"><?= ['admin' => 'Administration', 'seller' => 'Seller studio', 'rider' => 'Rider hub'][$dash] ?? '' ?></div>
  <nav class="sidebar__nav">
    <?php foreach ($menus as [$key, $label, $icon, $href]): ?>
      <a href="<?= url($href) ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>"><i class="fa-solid <?= $icon ?>"></i><span><?= e($label) ?></span>
        <?php if ($key === 'applications' && $pendingApps): ?><b class="pill"><?= $pendingApps ?></b><?php endif; ?><?php if ($key === 'riders' && $pendingRiders): ?><b class="pill"><?= $pendingRiders ?></b><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar__foot">
    <a href="<?= url('index.php') ?>" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View storefront</span></a>
    <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Log out</span></button></form>
  </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="dash-main">
  <header class="topbar">
    <button class="icon-btn d-lg-none" id="sidebarToggle" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
    <div class="topbar__title"><?= e($pageTitle ?? '') ?></div>
    <div class="topbar__right">
      <a class="icon-link" href="<?= url('notifications.php') ?>" aria-label="Notifications"><i class="fa-regular fa-bell"></i><span class="count-badge" <?= $notifN ? '' : 'hidden' ?>><?= $notifN ?></span></a>
      <div class="user-chip"><span class="avatar-btn"><?= e(strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span><span class="d-none d-md-inline"><?= e($user['full_name']) ?></span></div>
    </div>
  </header>
  <div class="dash-content">
    <?php render_flash(); ?>
