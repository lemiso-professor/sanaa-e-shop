<?php
/** Customer account layout helpers. */
function account_start(string $active, string $title): void
{
    global $pageTitle; $pageTitle = $title;
    include __DIR__ . '/header.php';
    $u = current_user();
    $links = ['index' => ['Overview', 'fa-house', 'customer/index.php'], 'orders' => ['My orders', 'fa-box', 'customer/orders.php'],
              'wishlist' => ['Wishlist', 'fa-heart', 'customer/wishlist.php'], 'addresses' => ['Addresses', 'fa-location-dot', 'customer/addresses.php'],
              'profile' => ['Account settings', 'fa-user-gear', 'customer/profile.php']];
    $links['rider'] = current_rider() ? ['Rider dashboard', 'fa-motorcycle', 'rider/index.php'] : ['Become a rider', 'fa-motorcycle', 'become-rider.php'];
    echo '<div class="container py-4 py-lg-5"><div class="row g-4"><div class="col-lg-3"><div class="mb-3 d-none d-lg-block"><span class="eyebrow">My account</span><h2 class="mt-1" style="font-size:var(--fs-xl)">' . e($u['full_name']) . '</h2></div><nav class="account-nav">';
    foreach ($links as $k => [$l, $i, $h]) echo '<a class="' . ($k === $active ? 'active' : '') . '" href="' . url($h) . '"><i class="fa-solid ' . $i . '"></i>' . e($l) . '</a>';
    echo '</nav></div><div class="col-lg-9">';
}
function account_end(): void
{
    echo '</div></div></div>';
    include __DIR__ . '/footer.php';
}
