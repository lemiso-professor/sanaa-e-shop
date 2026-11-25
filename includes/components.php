<?php
/** Reusable UI components. */

function wishlist_ids(): array
{
    static $ids = null;
    if ($ids === null) {
        $u = current_user();
        $ids = $u ? array_map('intval', array_column(rows('SELECT product_id FROM wishlists WHERE user_id = ?', [$u['id']]), 'product_id')) : [];
    }
    return $ids;
}

function product_card(array $p): string
{
    $wish = in_array((int)$p['id'], wishlist_ids(), true);
    $href = url('product.php?id=' . (int)$p['id']);
    $out = (int)$p['stock'] <= 0;
    $h  = '<article class="p-card">';
    $h .= '<div class="p-card__media"><a href="' . $href . '" aria-label="' . e($p['name']) . '"><img loading="lazy" src="' . e(upload_url('products', $p['image'] ?? null)) . '" alt="' . e($p['name']) . '"></a>';
    if ($out) $h .= '<span class="p-card__tag p-card__tag--out">Sold out</span>';
    elseif ((int)$p['stock'] <= 3) $h .= '<span class="p-card__tag">Only ' . (int)$p['stock'] . ' left</span>';
    $h .= '<form method="post" action="' . url('wishlist_action.php') . '" class="p-card__wish" data-ajax="wishlist">' . csrf_field()
        . '<input type="hidden" name="product_id" value="' . (int)$p['id'] . '"><input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI'] ?? '') . '">'
        . '<button class="icon-btn' . ($wish ? ' is-active' : '') . '" type="submit" aria-label="Toggle wishlist"><i class="' . ($wish ? 'fa-solid' : 'fa-regular') . ' fa-heart"></i></button></form>';
    if (!$out) {
        $h .= '<form method="post" action="' . url('cart_action.php') . '" class="p-card__quick" data-ajax="cart">' . csrf_field()
            . '<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="' . (int)$p['id'] . '"><input type="hidden" name="back" value="' . e($_SERVER['REQUEST_URI'] ?? '') . '">'
            . '<button class="btn btn-brand btn-sm w-100" type="submit"><i class="fa-solid fa-bag-shopping me-1"></i> Add to cart</button></form>';
    }
    $h .= '</div><div class="p-card__body">';
    $h .= '<div class="p-card__meta"><span>' . e($p['category_name'] ?? 'Creative') . '</span></div>';
    $h .= '<h3 class="p-card__title"><a href="' . $href . '">' . e($p['name']) . '</a></h3>';
    $h .= '<a class="p-card__shop" href="' . url('shop.php?slug=' . urlencode($p['shop_slug'])) . '">' . e($p['shop_name']) . '</a>';
    $h .= '<div class="p-card__foot"><strong class="price">' . money($p['price']) . '</strong>';
    if (!empty($p['avg_rating'])) $h .= '<span class="small text-muted"><i class="fa-solid fa-star text-terracotta"></i> ' . e($p['avg_rating']) . '</span>';
    $h .= '</div></div></article>';
    return $h;
}

function empty_state(string $icon, string $title, string $text = '', string $btnLabel = '', string $btnHref = ''): string
{
    $h = '<div class="empty-state"><div class="empty-state__icon"><i class="fa-solid ' . e($icon) . '"></i></div><h3>' . e($title) . '</h3>';
    if ($text) $h .= '<p>' . e($text) . '</p>';
    if ($btnLabel) $h .= '<a class="btn btn-brand" href="' . e(url($btnHref)) . '">' . e($btnLabel) . '</a>';
    return $h . '</div>';
}

/** Small POST form button with a JS confirm dialog (styled by app.js). */
function confirm_button(string $action, array $fields, string $label, string $message, string $class = 'btn-outline-danger btn-sm', string $icon = ''): string
{
    $h = '<form method="post" action="' . e($action) . '" class="d-inline" data-confirm="' . e($message) . '">' . csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return $h . '<button class="btn ' . $class . '" type="submit">' . ($icon ? '<i class="fa-solid ' . $icon . ' me-1"></i>' : '') . e($label) . '</button></form>';
}

function field_error(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
}
