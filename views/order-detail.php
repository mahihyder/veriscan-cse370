<?php
$lines = query($pdo, 'SELECT p.title, oi.quantity, oi.unit_price, oi.quantity * oi.unit_price AS line_total
    FROM order_items oi JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.order_item_id',
    [$order['order_id']])->fetchAll();
?>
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
        <details>
            <summary>Edit delivery</summary>
            <form method="post" action="index.php">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="delivery_save">
                <input type="hidden" name="order_id" value="<?= h($order['order_id']) ?>">
                <div class="fields">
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
<section class="panel" aria-labelledby="payment-title">
    <h2 id="payment-title">Payment</h2>
    <dl class="details">
        <div><dt>Method</dt><dd><?= h($order['payment_method']) ?></dd></div>
        <div><dt>Status</dt><dd><?= h($order['payment_status']) ?></dd></div>
        <div><dt>Transaction reference</dt><dd><?= h($order['payment_reference'] ?? 'Awaiting payment record') ?></dd></div>
        <div><dt>Amount</dt><dd><?= money($order['total_amount']) ?></dd></div>
        <?php if ($order['payment_updated_at']): ?><div><dt>Last updated</dt><dd><?= h($order['payment_updated_at']) ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($isStaff): ?>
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
</section>
<section class="panel" aria-labelledby="items-title">
    <h2 id="items-title">Order items</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Product</th><th scope="col">Quantity</th><th scope="col">Unit price</th><th scope="col" class="numeric">Line total</th></tr></thead>
            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr><th scope="row"><?= h($line['title']) ?></th><td><?= h($line['quantity']) ?></td><td><?= money($line['unit_price']) ?></td><td class="numeric"><?= money($line['line_total']) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
