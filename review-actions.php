<?php

$productId = positive_integer($_POST['product_id'] ?? null);
$returnPage = '?page=product&id=' . $productId . '#reviews';
$rating = positive_integer($_POST['rating'] ?? null);
if ($rating > 5) {
    throw new DomainException('Choose a rating from 1 to 5 stars.');
}
$comment = input('comment', 1000);

// A paid order establishes that this buyer purchased this product.
$purchased = query($pdo, "SELECT 1 FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
    WHERE oi.product_id = ? AND o.buyer_id = ? AND o.payment_status = 'Paid' LIMIT 1",
    [$productId, $buyerId])->fetchColumn();
if (!$purchased) {
    throw new DomainException('You can review this item after completing its payment.');
}

// The unique product/buyer pair gives each buyer one editable review per item.
query($pdo, 'INSERT INTO product_reviews (product_id, buyer_id, rating, comment)
    VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE
    rating = VALUES(rating), comment = VALUES(comment), updated_at = CURRENT_TIMESTAMP',
    [$productId, $buyerId, $rating, $comment]);
redirect_to($returnPage, 'Your review has been saved.');
