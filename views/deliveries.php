<?php
$deliveryId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$isDelivery = true;
$assignedOrders = query($pdo, 'SELECT o.*, u.name AS buyer FROM orders o
    JOIN users u ON u.user_id = o.buyer_id
    WHERE o.delivery_user_id = ? AND (? = 0 OR o.order_id = ?) ORDER BY o.order_id DESC',
    [$currentUser['user_id'], $deliveryId, $deliveryId])->fetchAll();
?>
<p class="market-eyebrow">DELIVERY WORKSPACE</p><h1><?= $deliveryId ? 'Delivery #' . h($deliveryId) : 'Your deliveries' ?></h1>
<?php if ($deliveryId && $assignedOrders): ?>
    <p><a href="index.php?page=deliveries">← All assigned deliveries</a></p>
    <?php $order = $assignedOrders[0]; require __DIR__ . '/order-detail.php'; ?>
<?php elseif (!$assignedOrders): ?>
    <section class="panel empty-state"><h2>No assigned deliveries</h2><p>Assigned orders will appear here.</p></section>
<?php else: ?>
    <div class="panel table-wrap"><table><thead><tr><th>Order</th><th>Buyer</th><th>Address</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($assignedOrders as $assigned): ?><tr><td><a href="index.php?page=deliveries&amp;id=<?= h($assigned['order_id']) ?>">#<?= h($assigned['order_id']) ?></a></td><td><?= h($assigned['buyer']) ?></td><td><?= h($assigned['delivery_address']) ?></td><td><?= h($assigned['delivery_status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
<?php endif; ?>
