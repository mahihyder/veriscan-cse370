<?php
$orderId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$baseSql = 'SELECT o.*, u.name AS buyer FROM orders o JOIN users u ON u.user_id = o.buyer_id';
$conditions = [];
$parameters = [];
if (!$isStaff) {
    $conditions[] = 'o.buyer_id = ?';
    $parameters[] = $buyerId;
}
if ($orderId) {
    $conditions[] = 'o.order_id = ?';
    $parameters[] = $orderId;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$orders = query($pdo, $baseSql . $where . ' ORDER BY o.order_id DESC', $parameters)->fetchAll();
?>
<?php if ($orderId): ?>
    <p class="back"><a href="index.php?page=orders">← All orders</a></p>
<?php endif; ?>
<p class="market-eyebrow"><?= $isStaff ? 'STAFF WORKSPACE' : 'YOUR FINDS, ALL IN ONE PLACE' ?></p>
<h1><?= $orderId ? 'Order #' . h($orderId) : ($isStaff ? 'Orders' : 'My orders') ?></h1>
<?php if (!$orders): ?>
    <section class="panel empty-state"><h2><?= $orderId ? 'Order unavailable.' : 'Your next story is waiting.' ?></h2><p><?= $orderId ? 'Choose an order from your history.' : 'Your orders will appear here once you find something you love.' ?></p><a class="nav-signup" href="index.php">Explore the marketplace →</a></section>
<?php elseif ($orderId): ?>
    <?php $order = $orders[0]; require __DIR__ . '/order-detail.php'; ?>
<?php else: ?>
    <div class="panel table-wrap">
        <table>
            <thead><tr><th scope="col">Order</th><th scope="col">Date</th><?php if ($isStaff): ?><th scope="col">Buyer</th><?php endif; ?><th scope="col">Order status</th><th scope="col">Delivery</th><th scope="col">Payment</th><th scope="col" class="numeric">Total</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <th scope="row"><a href="index.php?page=orders&amp;id=<?= h($order['order_id']) ?>">#<?= h($order['order_id']) ?></a></th>
                        <td><?= h(substr($order['order_date'], 0, 10)) ?></td>
                        <?php if ($isStaff): ?><td><?= h($order['buyer']) ?></td><?php endif; ?>
                        <td><?= h($order['order_status']) ?></td>
                        <td><?= h($order['delivery_status']) ?></td>
                        <td><span class="status-pill <?= strtolower(h($order['payment_status'])) ?>"><?= h($order['payment_status']) ?></span></td>
                        <td class="numeric"><?= money($order['total_amount']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
