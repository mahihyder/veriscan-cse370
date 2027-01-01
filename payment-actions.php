<?php

$orderId = positive_integer($_POST['order_id'] ?? null);
$returnPage = '?page=payment&id=' . $orderId;
$token = input('attempt_token', 64);
if (!preg_match('/^[a-f0-9]{64}$/D', $token)
    || ($_SESSION['payment_tokens'][$token] ?? null) !== $orderId) {
    throw new DomainException('This payment form expired. Please try again using the refreshed form.');
}
$method = choice('payment_method', PAYMENT_METHODS);
$outcome = choice('outcome', ['Paid', 'Failed']);

$pdo->beginTransaction();
$order = query($pdo, 'SELECT order_id, total_amount, payment_status, delivery_user_id, delivery_status FROM orders
    WHERE order_id = ? AND buyer_id = ? FOR UPDATE', [$orderId, $buyerId])->fetch();
if (!$order) {
    throw new DomainException('This order is unavailable.');
}

// An order lock and a unique token make retries and double clicks safe.
$previous = query($pdo, 'SELECT result FROM payment_attempts WHERE attempt_token = ? AND order_id = ?',
    [$token, $orderId])->fetchColumn();
if ($previous !== false || $order['payment_status'] === 'Paid') {
    $pdo->commit();
    redirect_to('?page=orders&id=' . $orderId, 'This payment result has already been recorded.');
}

$reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(8)));
query($pdo, 'INSERT INTO payment_attempts (order_id, method, amount, result, reference, attempt_token)
    VALUES (?, ?, ?, ?, ?, ?)', [$orderId, $method, $order['total_amount'], $outcome, $reference, $token]);
query($pdo, 'UPDATE orders SET payment_method = ?, payment_status = ?, payment_reference = ?,
    payment_updated_at = CURRENT_TIMESTAMP WHERE order_id = ?',
    [$method, $outcome, $outcome === 'Paid' ? $reference : null, $orderId]);
// Demo dispatch belongs to the same transaction as the successful payment.
// Keep an existing assignment and never assign the buyer to their own order.
$assigned = false;
if ($outcome === 'Paid' && !$order['delivery_user_id'] && $order['delivery_status'] === 'Pending dispatch') {
    $courier = query($pdo, 'SELECT u.user_id, u.name, u.phone FROM demo_couriers dc
        JOIN users u ON u.user_id = dc.user_id
        WHERE dc.enabled = TRUE AND u.password_hash IS NOT NULL AND u.user_id <> ?
        ORDER BY u.user_id LIMIT 1', [$buyerId])->fetch();
    if ($courier) {
        query($pdo, "UPDATE orders SET delivery_user_id = ?, delivery_person_name = ?,
            delivery_person_phone = ?, delivery_status = 'In transit', order_status = 'Processing',
            tracking_number = COALESCE(tracking_number, ?) WHERE order_id = ?",
            [$courier['user_id'], $courier['name'], $courier['phone'], 'VS-DEMO-' . $orderId, $orderId]);
        $assigned = true;
    }
}
$pdo->commit();

if ($outcome === 'Failed') {
    redirect_to($returnPage, 'Demo payment declined. Your order is saved and you can try again.', true);
}
redirect_to('?page=orders&id=' . $orderId, $assigned
    ? 'Demo payment complete. Your demo courier is assigned and delivery chat is ready.'
    : 'Demo payment complete. Your receipt is ready.');
