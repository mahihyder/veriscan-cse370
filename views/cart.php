<?php
$items = query($pdo, "SELECT p.product_id, p.title, p.price, p.stock_quantity, p.listing_status,
    ci.quantity, ci.quantity * p.price AS line_total
    FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
    WHERE ci.buyer_id = ? ORDER BY ci.added_date, ci.cart_item_id", [$buyerId])->fetchAll();
?>
<div class="page-heading"><div><p class="market-eyebrow">YOUR FINDS, ALMOST YOURS</p><h1>Your cart</h1></div><a class="quiet-link" href="index.php">Continue exploring →</a></div>
<?php if (!$items): ?>
    <section class="panel empty-state"><span class="empty-symbol" aria-hidden="true">↗</span><h2>A little room for something good.</h2><p>Your cart is waiting for your next find.</p><a class="nav-signup" href="index.php">Explore the marketplace →</a></section>
<?php else: ?>
    <?php
    $total = query($pdo, 'SELECT SUM(ci.quantity * p.price) FROM cart_items ci
        JOIN products p ON p.product_id = ci.product_id WHERE ci.buyer_id = ?', [$buyerId])->fetchColumn();
    $savedAddress = query($pdo, "SELECT CONCAT(street, ' ', zip) FROM user_addresses WHERE user_id = ? ORDER BY street, zip LIMIT 1",
        [$buyerId])->fetchColumn();
    $selectedMethod = 'bKash';
    ?>
    <div class="checkout-layout">
        <section class="cart-list" aria-label="Cart items">
            <?php foreach ($items as $item): ?>
                <?php $available = $item['listing_status'] === 'Active' && $item['stock_quantity'] > 0; ?>
                <article class="panel cart-line" <?= $available ? 'data-cart-line' : '' ?> data-price="<?= h($item['price']) ?>">
                    <a class="cart-thumb product-art <?= h(product_art($item['title'])) ?>" aria-label="<?= h($item['title']) ?>" href="index.php?page=product&amp;id=<?= h($item['product_id']) ?>"></a>
                    <div class="cart-line-body">
                        <h2><a href="index.php?page=product&amp;id=<?= h($item['product_id']) ?>"><?= h($item['title']) ?></a></h2>
                        <p class="muted"><?= money($item['price']) ?> each</p>
                        <?php if (!$available || $item['quantity'] > $item['stock_quantity']): ?>
                            <p class="stock-warning"><?= $available ? h($item['stock_quantity']) . ' available. Update your quantity.' : 'This item is currently unavailable.' ?></p>
                        <?php endif; ?>
                        <div class="actions">
                            <?php if ($available): ?>
                                <form method="post" action="index.php" class="inline-form">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="cart_update">
                                    <input type="hidden" name="product_id" value="<?= h($item['product_id']) ?>">
                                    <input type="number" name="quantity" aria-label="Quantity for <?= h($item['title']) ?>" min="1" max="<?= h($item['stock_quantity']) ?>" value="<?= h($item['quantity']) ?>" required>
                                    <button class="secondary" type="submit">Update</button>
                                </form>
                            <?php else: ?><span>Quantity <?= h($item['quantity']) ?></span><?php endif; ?>
                            <form method="post" action="index.php">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="action" value="cart_remove">
                                <input type="hidden" name="product_id" value="<?= h($item['product_id']) ?>">
                                <button class="text-button" type="submit" aria-label="Remove <?= h($item['title']) ?>">Remove</button>
                            </form>
                        </div>
                    </div>
                    <strong class="cart-line-total"><output><?= money($item['line_total']) ?></output></strong>
                </article>
            <?php endforeach; ?>
        </section>
        <aside class="panel checkout-summary" aria-labelledby="checkout-title">
            <h2 id="checkout-title">Make it yours</h2>
            <div class="order-total"><span>Order total</span><strong><?= money($total) ?></strong></div>
            <form method="post" action="index.php">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="checkout">
                <div class="fields">
                    <label>Delivery address <textarea name="address" maxlength="255" placeholder="House, street, area and city" required><?= h($savedAddress) ?></textarea></label>
                </div>
                <?php require __DIR__ . '/payment-methods.php'; ?>
                <p class="demo-note">Demo checkout. You’ll choose a sample payment result on the next screen.</p>
                <button class="wide-button" type="submit">Continue to payment <span aria-hidden="true">→</span></button>
            </form>
        </aside>
    </div>
<?php endif; ?>
