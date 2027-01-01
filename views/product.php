<?php
$product = query($pdo, "SELECT p.product_id, p.title, p.description, p.price, p.stock_quantity, c.name AS category
    FROM products p JOIN categories c ON c.category_id = p.category_id
    WHERE p.product_id = ? AND p.listing_status = 'Active'", [(int) ($_GET['id'] ?? 0)])->fetch();
?>
<p class="back"><a href="index.php">← Back to discover</a></p>
<?php if (!$product): ?>
    <section class="panel empty-state"><h1>Product unavailable</h1><p>Find something else you’ll love in the marketplace.</p><a class="nav-signup" href="index.php">Explore more →</a></section>
<?php else: ?>
    <article class="product-detail">
        <div class="detail-art product-art <?= h(product_art($product['title'])) ?>" role="img" aria-label="Representative image of <?= h($product['title']) ?>"></div>
        <div class="product-info">
            <p class="market-eyebrow"><?= h($product['category']) ?></p>
            <h1><?= h($product['title']) ?></h1>
            <p class="detail-price"><?= money($product['price']) ?></p>
            <span class="status-pill <?= $product['stock_quantity'] ? 'available' : 'unavailable' ?>"><?= $product['stock_quantity'] ? h($product['stock_quantity']) . ' available' : 'Out of stock' ?></span>
            <div class="product-description"><h2>About this find</h2><p><?= h($product['description'] ?? 'No description available.') ?></p></div>
            <?php if ($product['stock_quantity'] > 0 && !$currentUser): ?>
                <a class="nav-signup wide-button" href="auth.php">Sign in to add to cart <span aria-hidden="true">→</span></a>
            <?php elseif ($product['stock_quantity'] > 0): ?>
                <form method="post" action="index.php" class="purchase-form">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="cart_add">
                    <input type="hidden" name="product_id" value="<?= h($product['product_id']) ?>">
                    <label for="quantity">Quantity</label>
                    <div class="purchase-controls">
                        <input id="quantity" name="quantity" type="number" min="1" max="<?= h($product['stock_quantity']) ?>" value="1" required>
                        <button class="wide-button" type="submit">Add to cart <span aria-hidden="true">→</span></button>
                    </div>
                </form>
            <?php endif; ?>
            <div class="product-payment-info"><span>Demo payment options</span><span class="method-names">bKash · Visa · Mastercard</span></div>
        </div>
    </article>
<?php endif; ?>
