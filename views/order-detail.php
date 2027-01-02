<?php
$isDelivery = $isDelivery ?? false;
$lines = query($pdo, 'SELECT p.product_id, p.title, oi.quantity, oi.unit_price, oi.quantity * oi.unit_price AS line_total
    FROM order_items oi JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.order_item_id',
    [$order['order_id']])->fetchAll();
$attempts = query($pdo, 'SELECT method, amount, result, reference, created_at FROM payment_attempts
    WHERE order_id = ? ORDER BY payment_attempt_id DESC', [$order['order_id']])->fetchAll();
?>
<div class="order-overview panel">
    <div><p class="market-eyebrow">PLACED <?= h(substr($order['order_date'], 0, 10)) ?></p><p class="overview-total"><?= money($order['total_amount']) ?></p><span class="status-pill <?= strtolower(h($order['payment_status'])) ?>"><?= h($order['payment_status']) ?></span></div>
    <div class="overview-action">
        <?php if ($order['payment_method'] === 'Cash on delivery' && $order['payment_status'] !== 'Paid'): ?>
            <p class="receipt-title">Pay cash on arrival</p>
            <p class="muted"><?= money($order['total_amount']) ?> due on delivery. Payment pending.</p>
        <?php elseif (!$isStaff && !$isDelivery && $order['payment_status'] !== 'Paid'): ?>
            <p>Complete the demo checkout for your saved order.</p><a class="nav-signup" href="index.php?page=payment&amp;id=<?= h($order['order_id']) ?>"><?= $order['payment_status'] === 'Failed' ? 'Try payment again' : 'Complete payment' ?> →</a>
        <?php elseif ($order['payment_status'] === 'Paid'): ?>
            <p class="receipt-title"><?= $attempts ? 'Demo payment recorded' : 'Payment recorded' ?></p><p class="muted">Reference <?= h($order['payment_reference'] ?? 'Awaiting reference') ?></p>
        <?php endif; ?>
        <?php if (!empty($order['delivery_user_id']) && $order['delivery_status'] === 'In transit' && ((int) $currentUser['user_id'] === (int) $order['buyer_id'] || (int) $currentUser['user_id'] === (int) $order['delivery_user_id'])): ?>
            <a class="view-cart-button" href="#delivery-chat"><?= $isDelivery ? 'Open delivery chat' : 'Chat with your courier' ?> →</a>
        <?php endif; ?>
    </div>
</div>
<ol class="delivery-steps" aria-label="Order progress">
    <li class="complete">Order placed</li>
    <li class="<?= $order['delivery_status'] !== 'Pending dispatch' ? 'complete' : '' ?>">In transit</li>
    <li class="<?= $order['delivery_status'] === 'Delivered' ? 'complete' : '' ?>">Delivered</li>
</ol>
<section class="panel" aria-labelledby="delivery-title">
    <h2 id="delivery-title">Delivery and tracking</h2>
    <dl class="details">
        <div><dt>Order status</dt><dd><?= h($order['order_status']) ?></dd></div>
        <div><dt>Delivery status</dt><dd><?= h($order['delivery_status']) ?></dd></div>
        <div><dt>Tracking number</dt><dd><?= h($order['tracking_number'] ?? 'Awaiting assignment') ?></dd></div>
        <div><dt>Delivery address</dt><dd><?= h($order['delivery_address']) ?></dd></div>
        <div><dt>Delivery person</dt><dd><?= h($order['delivery_person_name'] ?? 'Awaiting assignment') ?></dd></div>
        <div><dt>Delivery phone</dt><dd><?= h($order['delivery_person_phone'] ?? 'Awaiting assignment') ?></dd></div>
    </dl>
    <?php if ($isStaff): ?>
        <?php $couriers = query($pdo, 'SELECT user_id, name, email FROM users WHERE password_hash IS NOT NULL AND user_id <> ? ORDER BY name', [$order['buyer_id']])->fetchAll(); ?>
        <details>
            <summary>Edit delivery</summary>
            <form method="post" action="index.php">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="delivery_save">
                <input type="hidden" name="order_id" value="<?= h($order['order_id']) ?>">
                <div class="fields">
                    <label>Courier account <select name="delivery_user_id"><option value="">Assign an account to enable chat</option><?php foreach ($couriers as $courier): ?><option value="<?= h($courier['user_id']) ?>" <?= (int) ($order['delivery_user_id'] ?? 0) === (int) $courier['user_id'] ? 'selected' : '' ?>><?= h($courier['name']) ?> · <?= h($courier['email']) ?></option><?php endforeach; ?></select></label>
                    <label>Delivery status <select name="delivery_status"><?php options(DELIVERY_STATUSES, $order['delivery_status']); ?></select></label>
                    <label>Tracking number <input name="tracking" maxlength="60" value="<?= h($order['tracking_number']) ?>"></label>
                    <label>Delivery person <input name="delivery_name" maxlength="100" value="<?= h($order['delivery_person_name']) ?>"></label>
                    <label>Delivery phone <input type="tel" name="delivery_phone" maxlength="25" value="<?= h($order['delivery_person_phone']) ?>"></label>
                </div>
                <button type="submit">Save delivery</button>
            </form>
        </details>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/delivery-chat.php'; ?>
<section class="panel" aria-labelledby="payment-title">
    <h2 id="payment-title">Payment</h2>
    <dl class="details">
        <div><dt>Method</dt><dd><?= h($order['payment_method']) ?></dd></div>
        <div><dt>Status</dt><dd><?= h($order['payment_status']) ?></dd></div>
        <div><dt>Transaction reference</dt><dd><?= h($order['payment_reference'] ?? 'Awaiting payment record') ?></dd></div>
        <div><dt>Amount</dt><dd><?= money($order['total_amount']) ?></dd></div>
        <?php if ($order['payment_updated_at']): ?><div><dt>Last updated</dt><dd><?= h($order['payment_updated_at']) ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($isStaff && !$attempts): ?>
        <details>
            <summary>Edit payment</summary>
            <form method="post" action="index.php">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="payment_save">
                <input type="hidden" name="order_id" value="<?= h($order['order_id']) ?>">
                <div class="fields">
                    <label>Payment method <select name="payment_method"><?php options(PAYMENT_METHODS, $order['payment_method']); ?></select></label>
                    <label>Payment status <select name="payment_status"><?php options(PAYMENT_STATUSES, $order['payment_status']); ?></select></label>
                    <label>Demo transaction reference <input name="reference" maxlength="100" value="<?= h($order['payment_reference']) ?>"></label>
                </div>
                <button type="submit">Save payment</button>
            </form>
        </details>
    <?php endif; ?>
    <?php if ($attempts): ?>
        <details class="payment-history"><summary>Demo payment history</summary><div class="table-wrap"><table><thead><tr><th>When</th><th>Method</th><th>Result</th><th>Reference</th></tr></thead><tbody>
            <?php foreach ($attempts as $attempt): ?><tr><td><?= h($attempt['created_at']) ?></td><td><?= h($attempt['method']) ?></td><td><span class="status-pill <?= strtolower(h($attempt['result'])) ?>"><?= h($attempt['result']) ?></span></td><td><?= h($attempt['reference']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></details>
    <?php endif; ?>
</section>
<section class="panel" aria-labelledby="items-title">
    <h2 id="items-title">Order items</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Product</th><th scope="col">Quantity</th><th scope="col">Unit price</th><th scope="col" class="numeric">Line total</th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <th scope="row">
                            <?php if ($isStaff): ?>
                                <?= h($line['title']) ?>
                            <?php else: ?>
                                <a href="index.php?page=product&amp;id=<?= h($line['product_id']) ?>#reviews"><?= h($line['title']) ?></a>
                            <?php endif; ?>
                        </th>
                        <td><?= h($line['quantity']) ?></td>
                        <td><?= money($line['unit_price']) ?></td>
                        <td class="numeric"><?= money($line['line_total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
