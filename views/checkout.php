<?php
$checkoutItems = query($pdo, 'SELECT p.product_id, p.title, p.price, ci.quantity,
    ci.quantity * p.price AS line_total FROM cart_items ci
    JOIN products p ON p.product_id = ci.product_id WHERE ci.buyer_id = ? ORDER BY ci.cart_item_id', [$buyerId])->fetchAll();
$checkoutTotal = query($pdo, 'SELECT SUM(ci.quantity * p.price) FROM cart_items ci
    JOIN products p ON p.product_id = ci.product_id WHERE ci.buyer_id = ?', [$buyerId])->fetchColumn();
$savedAddress = query($pdo, "SELECT CONCAT(street, ' ', zip) FROM user_addresses WHERE user_id = ? ORDER BY street, zip LIMIT 1", [$buyerId])->fetchColumn();
$selectedMethod = 'bKash';
?>
<ol class="checkout-progress" aria-label="Checkout progress">
    <li><a href="index.php?page=cart">Cart</a></li>
    <li class="active">Review order</li>
    <li>Payment</li>
    <li>Confirmation</li>
</ol>
<h1>Checkout</h1>
<?php if (!$checkoutItems): ?>
    <section class="panel empty-state">
        <h2>Your cart is empty</h2>
        <a class="nav-signup" href="index.php">Continue shopping →</a>
    </section>
<?php else: ?>
    <form class="checkout-layout review-form" method="post" action="index.php">
        <?php csrf_field(); ?>
        <input type="hidden" name="action" value="checkout">
        <div>
            <section class="panel checkout-section">
                <h2><span class="step-number">1</span> Delivery address</h2>
                <label class="address-label" for="checkout-address">House, street, area and city</label>
                <textarea id="checkout-address" name="address" maxlength="255" required placeholder="Enter the complete delivery address"><?= h($savedAddress) ?></textarea>
            </section>
            <section class="panel checkout-section">
                <h2><span class="step-number">2</span> Payment method</h2>
                <?php require __DIR__ . '/payment-methods.php'; ?>
                <p class="demo-note">Classroom demo checkout. The next screen lets you complete or decline a sample payment.</p>
            </section>
            <section class="panel checkout-section">
                <h2><span class="step-number">3</span> Review your items</h2>
                <?php foreach ($checkoutItems as $item): ?>
                    <article class="review-item">
                        <div class="cart-thumb product-art <?= h(product_art($item['title'])) ?>" aria-hidden="true"></div>
                        <div>
                            <h3><?= h($item['title']) ?></h3>
                            <p>Quantity <?= h($item['quantity']) ?> · <?= money($item['price']) ?> each</p>
                            <strong><?= money($item['line_total']) ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        </div>
        <aside class="panel checkout-summary">
            <h2>Order summary</h2>
            <div class="order-total">
                <span><?= count($checkoutItems) ?> <?= count($checkoutItems) === 1 ? 'product' : 'products' ?></span>
                <strong><?= money($checkoutTotal) ?></strong>
            </div>
            <p class="summary-note">Check the items and address before continuing.</p>
            <button class="wide-button" type="submit">Place order and continue →</button>
            <a class="edit-cart-link" href="index.php?page=cart">Edit your cart</a>
        </aside>
    </form>
<?php endif; ?>
