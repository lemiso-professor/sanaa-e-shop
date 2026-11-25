<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_post()) redirect('index.php');
$u = require_customer();
$pid = (int)post('product_id'); $rating = (int)post('rating'); $comment = mb_substr(post('comment'), 0, 1000);
$back = 'product.php?id=' . $pid . '#reviews';
if ($rating < 1 || $rating > 5) { flash('error', 'Please choose a rating from 1 to 5.'); redirect($back); }
if (!has_purchased((int)$u['id'], $pid)) { flash('error', 'You can only review products from delivered orders.'); redirect($back); }
q('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)', [$pid, $u['id'], $rating, $comment]);
flash('success', 'Thank you! Your review has been saved.');
redirect($back);
