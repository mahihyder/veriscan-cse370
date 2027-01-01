<?php
$orderId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$order = query($pdo, 'SELECT order_id, total_amount, payment_method, payment_status FROM orders
    WHERE order_id = ? AND buyer_id = ?', [$orderId, $buyerId])->fetch();
?>
<p class="back"><a href="index.php?page=orders<?= $order ? '&amp;id=' . h($orderId) : '' ?>">← Back to orders</a></p>
<?php if (!$order): ?>
    <h1>Order unavailable</h1>
<?php elseif ($order['payment_status'] === 'Paid'): ?>
    <section class="panel payment-box"><span class="status-pill paid">Paid</span><h1>You’re all set.</h1><p>This order already has a saved payment.</p><a class="nav-signup" href="index.php?page=orders&amp;id=<?= h($orderId) ?>">View receipt →</a></section>
<?php else: ?>
    <?php
    $selectedMethod = in_array($order['payment_method'], PAYMENT_METHODS, true) ? $order['payment_method'] : 'bKash';
    $attemptToken = bin2hex(random_bytes(32));
    $_SESSION['payment_tokens'][$attemptToken] = (int) $orderId;
    if (count($_SESSION['payment_tokens']) > 20) {
        array_shift($_SESSION['payment_tokens']);
    }
    ?>
    <section class="panel payment-box">
        <p class="market-eyebrow">LOCAL DEMO CHECKOUT</p>
        <h1>One last step.</h1>
        <p class="muted">Complete a sample payment for order #<?= h($orderId) ?>.</p>
        <div class="payment-amount"><span>Total to pay</span><strong><?= money($order['total_amount']) ?></strong></div>
        <form method="post" action="index.php">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="payment_demo">
            <input type="hidden" name="order_id" value="<?= h($orderId) ?>">
            <input type="hidden" name="attempt_token" value="<?= h($attemptToken) ?>">
            <?php require __DIR__ . '/payment-methods.php'; ?>
            <p class="demo-note">Classroom simulation. This records a demo result without charging money or asking for card details.</p>
            <button class="wide-button" name="outcome" value="Paid" type="submit">Complete demo payment <span aria-hidden="true">→</span></button>
            <button class="text-button" name="outcome" value="Failed" type="submit">Simulate a declined payment</button>
        </form>
    </section>
<?php endif; ?>
