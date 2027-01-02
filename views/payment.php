<?php
$orderId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$order = query($pdo, 'SELECT order_id, total_amount, payment_method, payment_status FROM orders
    WHERE order_id = ? AND buyer_id = ?', [$orderId, $buyerId])->fetch();
?>
<ol class="checkout-progress" aria-label="Checkout progress"><li>Cart</li><li>Review order</li><li class="active">Payment</li><li>Confirmation</li></ol>
<p class="back"><a href="index.php?page=orders<?= $order ? '&amp;id=' . h($orderId) : '' ?>">← Back to order</a></p>
<?php if (!$order): ?>
    <h1>Order unavailable</h1>
<?php elseif ($order['payment_status'] === 'Paid'): ?>
    <section class="panel payment-box"><span class="status-pill paid">Paid</span><h1>You’re all set.</h1><p>This order already has a saved payment.</p><a class="nav-signup" href="index.php?page=orders&amp;id=<?= h($orderId) ?>">View receipt →</a></section>
<?php elseif ($order['payment_method'] === 'Cash on delivery'): ?>
    <section class="panel payment-box">
        <span class="status-pill">Cash on delivery</span>
        <h1>Pay when your order arrives</h1>
        <p>Amount due: <?= money($order['total_amount']) ?>. Payment stays Pending until cash collection is recorded by staff.</p>
        <a class="nav-signup" href="index.php?page=orders&amp;id=<?= h($orderId) ?>">Track your order →</a>
    </section>
<?php else: ?>
    <?php
    $availableMethods = PAYMENT_METHODS;
    $selectedMethod = in_array($order['payment_method'], PAYMENT_METHODS, true) ? $order['payment_method'] : 'bKash';
    $attemptToken = bin2hex(random_bytes(32));
    $_SESSION['payment_tokens'][$attemptToken] = (int) $orderId;
    if (count($_SESSION['payment_tokens']) > 20) {
        array_shift($_SESSION['payment_tokens']);
    }
    ?>
    <div class="checkout-layout payment-review-layout">
    <section class="panel payment-review">
        <p class="market-eyebrow">LOCAL DEMO CHECKOUT</p>
        <h1>Confirm your payment</h1>
        <p class="muted">Confirm your payment choice for order #<?= h($orderId) ?>. You can switch to cash on delivery here.</p>
        <form method="post" action="index.php" data-payment-form>
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="payment_demo">
            <input type="hidden" name="order_id" value="<?= h($orderId) ?>">
            <input type="hidden" name="attempt_token" value="<?= h($attemptToken) ?>">
            <?php require __DIR__ . '/payment-methods.php'; ?>
            <p class="demo-note" data-payment-note>Digital methods record a classroom demo result. Cash on delivery is paid when the order arrives.</p>
            <button class="wide-button" name="outcome" value="Paid" type="submit" data-payment-confirm><span data-payment-label>Confirm payment choice</span><span aria-hidden="true"><?= money($order['total_amount']) ?></span></button>
            <button class="text-button" name="outcome" value="Failed" type="submit" data-payment-decline>Simulate a declined payment</button>
        </form>
    </section>
    <aside class="panel checkout-summary"><h2>Payment summary</h2><p>Order #<?= h($orderId) ?></p><div class="order-total"><span>Total to pay</span><strong><?= money($order['total_amount']) ?></strong></div><p class="summary-note">Your order is saved. A successful demo payment adds a receipt to your order history.</p></aside>
    </div>
<?php endif; ?>
