<?php

$orderId = positive_integer($_POST['order_id'] ?? null);
$returnPage = '?page=payment&id=' . $orderId;
$token = input('attempt_token', 64);
if (!preg_match('/^[a-f0-9]{64}$/D', $token)
    || ($_SESSION['payment_tokens'][$token] ?? null) !== $orderId) {
    throw new DomainException('This payment form expired. Please try again using the refreshed form.');
}
$method = choice('payment_method', DIGITAL_PAYMENT_METHODS);
$outcome = choice('outcome', ['Paid', 'Failed']);

$pdo->beginTransaction();
$order = query($pdo, 'SELECT order_id, total_amount, payment_method, payment_status FROM orders
    WHERE order_id = ? AND buyer_id = ? FOR UPDATE', [$orderId, $buyerId])->fetch();
if (!$order) {
    throw new DomainException('This order is unavailable.');
}
if ($order['payment_method'] === 'Cash on delivery') {
    throw new DomainException('Cash on delivery is collected at delivery, not through online demo payment.');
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
$assigned = $outcome === 'Paid' && assign_demo_courier($pdo, $orderId, (int) $buyerId);
$pdo->commit();

if ($outcome === 'Failed') {
    redirect_to($returnPage, 'Demo payment declined. Your order is saved and you can try again.', true);
}
redirect_to('?page=orders&id=' . $orderId, $assigned
    ? 'Demo payment complete. Your demo courier is assigned and delivery chat is ready.'
    : 'Demo payment complete. Your receipt is ready.');
