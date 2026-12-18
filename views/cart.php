<?php
$items = query($pdo, "SELECT p.product_id, p.title, p.price, p.stock_quantity, p.listing_status,
    ci.quantity, ci.quantity * p.price AS line_total
    FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
    WHERE ci.buyer_id = ? ORDER BY ci.added_date, ci.cart_item_id", [$buyerId])->fetchAll();
?>
<h1>Your cart</h1>
<?php if (!$items): ?>
    <p>Your cart is empty. <a href="index.php?page=browse">Browse products</a>.</p>
<?php else: ?>
    <?php
    $total = query($pdo, 'SELECT SUM(ci.quantity * p.price) FROM cart_items ci
        JOIN products p ON p.product_id = ci.product_id WHERE ci.buyer_id = ?', [$buyerId])->fetchColumn();
    $savedAddress = query($pdo, "SELECT CONCAT(street, ' ', zip) FROM user_addresses WHERE user_id = ? ORDER BY street, zip LIMIT 1",
        [$buyerId])->fetchColumn();
    ?>
    <section class="panel" aria-label="Cart items">
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Product</th><th scope="col">Unit price</th><th scope="col">Quantity</th><th scope="col" class="numeric">Line total</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $available = $item['listing_status'] === 'Active' && $item['stock_quantity'] > 0; ?>
                    <tr <?= $available ? 'data-cart-line' : '' ?> data-price="<?= h($item['price']) ?>">
                        <th scope="row">
                            <a href="index.php?page=product&amp;id=<?= h($item['product_id']) ?>"><?= h($item['title']) ?></a>
                            <?php if (!$available || $item['quantity'] > $item['stock_quantity']): ?>
                                <br><small><?= $available ? h($item['stock_quantity']) . ' available' : 'Unavailable' ?></small>
                            <?php endif; ?>
                        </th>
                        <td><?= money($item['price']) ?></td>
                        <td>
                            <div class="actions">
                                <?php if ($available): ?>
                                    <form method="post" action="index.php" class="inline-form">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="action" value="cart_update">
                                        <input type="hidden" name="product_id" value="<?= h($item['product_id']) ?>">
                                        <input type="number" name="quantity" aria-label="Quantity for <?= h($item['title']) ?>" min="1" max="<?= h($item['stock_quantity']) ?>" value="<?= h($item['quantity']) ?>" required>
                                        <button class="secondary" type="submit">Update</button>
                                    </form>
                                <?php else: ?>
                                    <span><?= h($item['quantity']) ?></span>
                                <?php endif; ?>
                                <form method="post" action="index.php">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="cart_remove">
                                    <input type="hidden" name="product_id" value="<?= h($item['product_id']) ?>">
                                    <button class="secondary" type="submit" aria-label="Remove <?= h($item['title']) ?>">Remove</button>
                                </form>
                            </div>
                        </td>
                        <td class="numeric"><output><?= money($item['line_total']) ?></output></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="summary"><span>Cart total</span><strong><?= money($total) ?></strong></p>
    </section>
    <section class="panel narrow" aria-labelledby="checkout-title">
        <h2 id="checkout-title">Checkout</h2>
        <form method="post" action="index.php">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="checkout">
            <div class="fields">
                <label>Delivery address <input name="address" maxlength="255" value="<?= h($savedAddress) ?>" required></label>
                <label>Payment method <select name="payment_method" required><?php options(PAYMENT_METHODS); ?></select></label>
            </div>
            <p class="muted">Demo checkout records your payment method in the order.</p>
            <button type="submit">Place order</button>
        </form>
    </section>
<?php endif; ?>
