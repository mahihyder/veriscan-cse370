<?php
$items = query($pdo, "SELECT p.product_id, p.title, p.price, p.stock_quantity, p.listing_status,
    ci.quantity, ci.quantity * p.price AS line_total
    FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
    WHERE ci.buyer_id = ? ORDER BY ci.added_date, ci.cart_item_id", [$buyerId])->fetchAll();
?>
<div class="page-heading"><h1>Shopping cart</h1><a class="quiet-link" href="index.php">Continue shopping →</a></div>
<?php if (!$items): ?>
    <section class="panel empty-state"><h2>Your cart is empty</h2><p>Add products to your cart to get started.</p><a class="nav-signup" href="index.php">Continue shopping →</a></section>
<?php else: ?>
    <?php
    $total = query($pdo, 'SELECT SUM(ci.quantity * p.price) FROM cart_items ci
        JOIN products p ON p.product_id = ci.product_id WHERE ci.buyer_id = ?', [$buyerId])->fetchColumn();
    $itemCount = array_sum(array_column($items, 'quantity'));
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
            <h2 id="checkout-title">Order summary</h2>
            <p class="subtotal-label">Subtotal (<?= h($itemCount) ?> <?= $itemCount === 1 ? 'item' : 'items' ?>)</p>
            <p class="purchase-price"><?= money($total) ?></p>
            <a class="nav-signup wide-button" href="index.php?page=checkout">Proceed to checkout →</a>
            <p class="demo-note">Review your delivery address and payment method before placing your order.</p>
        </aside>
    </div>
<?php endif; ?>
