<?php

$returnPage = '?page=cart';
if (!in_array($action, ['cart_add', 'cart_update', 'cart_remove', 'checkout', 'payment_demo', 'review_save'], true)) {
    throw new DomainException('This action is unavailable in buyer view.');
}

if ($action === 'payment_demo') {
    require __DIR__ . '/payment-actions.php';
}

if ($action === 'review_save') {
    require __DIR__ . '/review-actions.php';
}

// Serialize changes to the same buyer's cart, including checkout from another tab.
$pdo->beginTransaction();
query($pdo, 'SELECT user_id FROM buyers WHERE user_id = ? FOR UPDATE', [$buyerId]);

if ($action === 'checkout') {
    $returnPage = '?page=checkout';
    $address = input('address', 255);
    $method = choice('payment_method', PAYMENT_METHODS);
    $items = query($pdo, 'SELECT product_id, quantity FROM cart_items WHERE buyer_id = ? ORDER BY product_id',
        [$buyerId])->fetchAll();
    if (!$items) {
        throw new DomainException('Add a product to your cart before placing an order.');
    }

    // Each stock update acquires a row lock. Any shortfall rolls back the entire order.
    foreach ($items as $item) {
        $stock = query($pdo, "UPDATE products SET stock_quantity = stock_quantity - ?
            WHERE product_id = ? AND listing_status = 'Active' AND stock_quantity >= ?",
            [$item['quantity'], $item['product_id'], $item['quantity']]);
        if ($stock->rowCount() !== 1) {
            throw new DomainException('Stock changed. Update your cart and try again.');
        }
    }

    query($pdo, 'INSERT INTO orders (buyer_id, delivery_address, payment_method, total_amount)
        SELECT ?, ?, ?, SUM(ci.quantity * p.price)
        FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
        WHERE ci.buyer_id = ?', [$buyerId, $address, $method, $buyerId]);
    $orderId = $pdo->lastInsertId();

    // Copy the current price and quantity into the order for a permanent sales record.
    query($pdo, 'INSERT INTO order_items (order_id, product_id, quantity, unit_price, sold_date)
        SELECT ?, ci.product_id, ci.quantity, p.price, CURRENT_DATE
        FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
        WHERE ci.buyer_id = ?', [$orderId, $buyerId]);
    query($pdo, 'DELETE FROM cart_items WHERE buyer_id = ?', [$buyerId]);
    if ($method === 'Cash on delivery') {
        $assigned = assign_demo_courier($pdo, (int) $orderId, (int) $buyerId);
        $pdo->commit();
        redirect_to('?page=orders&id=' . $orderId, $assigned
            ? 'Cash on delivery order confirmed. Your demo courier is assigned. Pay cash on arrival.'
            : 'Cash on delivery order confirmed. Pay cash on arrival; courier assignment is pending.');
    }
    $pdo->commit();
    redirect_to('?page=payment&id=' . $orderId, 'Your order is saved. Complete your demo payment below.');
}

$productId = positive_integer($_POST['product_id'] ?? null);
if ($action === 'cart_remove') {
    query($pdo, 'DELETE FROM cart_items WHERE buyer_id = ? AND product_id = ?', [$buyerId, $productId]);
    $pdo->commit();
    redirect_to($returnPage, 'Item removed from your cart.');
}

$quantity = positive_integer($_POST['quantity'] ?? null);
$product = query($pdo, "SELECT stock_quantity FROM products WHERE product_id = ? AND listing_status = 'Active'",
    [$productId])->fetch();
$currentQuantity = query($pdo, 'SELECT quantity FROM cart_items WHERE buyer_id = ? AND product_id = ?',
    [$buyerId, $productId])->fetchColumn();
$newQuantity = $action === 'cart_add' ? (int) $currentQuantity + $quantity : $quantity;
if (!$product || $newQuantity > $product['stock_quantity']) {
    throw new DomainException('The requested quantity exceeds available stock.');
}

if ($action === 'cart_update') {
    if ($currentQuantity === false) {
        throw new DomainException('That item is no longer in your cart.');
    }
    query($pdo, 'UPDATE cart_items SET quantity = ? WHERE buyer_id = ? AND product_id = ?',
        [$newQuantity, $buyerId, $productId]);
} else {
    query($pdo, 'INSERT INTO cart_items (buyer_id, product_id, quantity) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)', [$buyerId, $productId, $newQuantity]);
}
$pdo->commit();
redirect_to($returnPage, $action === 'cart_add' ? 'Product added to your cart.' : 'Cart quantity updated.');
