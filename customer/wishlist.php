<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/account.php';
$u = require_customer();
$items = rows('SELECT ' . PRODUCT_COLS . ' FROM wishlists w JOIN products p ON p.id = w.product_id JOIN seller_shops s ON s.id = p.shop_id LEFT JOIN categories c ON c.id = p.category_id WHERE w.user_id = ? AND ' . PUBLIC_WHERE . ' ORDER BY w.created_at DESC', [$u['id']]);
account_start('wishlist', 'Wishlist');
?>
<div class="page-actions"><h1>Wishlist</h1></div>
<?php if ($items): ?><div class="row g-4 row-cols-2 row-cols-md-3"><?php foreach ($items as $p): ?><div class="col"><?= product_card($p) ?></div><?php endforeach; ?></div>
<?php else: echo empty_state('fa-heart', 'Your wishlist is empty', 'Tap the heart on any product to save it for later.', 'Discover products', 'products.php'); endif; ?>
<?php account_end(); ?>
