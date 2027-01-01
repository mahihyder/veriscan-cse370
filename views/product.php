<?php
$product = query($pdo, "SELECT p.product_id, p.title, p.description, p.price, p.stock_quantity, c.name AS category
    FROM products p JOIN categories c ON c.category_id = p.category_id
    WHERE p.product_id = ? AND p.listing_status = 'Active'", [(int) ($_GET['id'] ?? 0)])->fetch();
?>
<p class="back"><a href="index.php?page=browse">← Browse products</a></p>
<?php if (!$product): ?>
    <h1>Product unavailable</h1>
<?php else: ?>
    <article class="panel narrow">
        <p class="muted"><?= h($product['category']) ?></p>
        <h1><?= h($product['title']) ?></h1>
        <p><?= h($product['description'] ?? 'No description available.') ?></p>
        <p class="price"><?= money($product['price']) ?></p>
        <?php if ($product['stock_quantity'] > 0 && !$currentUser): ?>
            <a class="nav-signup" href="auth.php">Sign in to add to cart <span aria-hidden="true">↗</span></a>
        <?php elseif ($product['stock_quantity'] > 0): ?>
            <form method="post" action="index.php" class="inline-form">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="cart_add">
                <input type="hidden" name="product_id" value="<?= h($product['product_id']) ?>">
                <label for="quantity">Quantity</label>
                <input id="quantity" name="quantity" type="number" min="1" max="<?= h($product['stock_quantity']) ?>" value="1" required>
                <button type="submit">Add to cart</button>
            </form>
        <?php else: ?>
            <p>Out of stock</p>
        <?php endif; ?>
    </article>
<?php endif; ?>
