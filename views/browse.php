<?php
$categories = query($pdo, 'SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
$category = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

// A join supplies the category name. The WHERE clause applies the selected filter.
$products = query($pdo, "SELECT p.product_id, p.title, p.price, p.stock_quantity, c.name AS category
    FROM products p JOIN categories c ON c.category_id = p.category_id
    WHERE p.listing_status = 'Active' AND (? = 0 OR p.category_id = ?)
    ORDER BY p.title", [$category, $category])->fetchAll();
?>
<section class="market-intro">
    <div><p class="market-eyebrow">THE EVERYDAY, RECONSIDERED</p><h1>Your next great find<br>is already out there.</h1><p>Discover books, tech, and pieces for your space.<br>Give something good a second chapter.</p></div>
    <a class="intro-link" href="<?= $currentUser ? 'index.php?page=cart' : 'auth.php?mode=signup' ?>"><?= $currentUser ? 'Open your cart →' : 'Make yourself at home ↗' ?></a>
</section>
<div class="page-heading">
    <h2>Explore the marketplace</h2>
    <form class="inline-form" method="get" action="index.php">
        <input type="hidden" name="page" value="browse">
        <label for="category">Category</label>
        <select name="category" id="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $row): ?>
                <option value="<?= h($row['category_id']) ?>" <?= (int) $row['category_id'] === $category ? 'selected' : '' ?>><?= h($row['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
    </form>
</div>
<?php if (!$products): ?>
    <p>No products in this category.</p>
<?php endif; ?>
<div class="product-grid">
    <?php foreach ($products as $product): ?>
        <article class="panel product-card">
            <p class="muted"><?= h($product['category']) ?></p>
            <h2><a href="index.php?page=product&amp;id=<?= h($product['product_id']) ?>"><?= h($product['title']) ?></a></h2>
            <div class="split">
                <strong><?= money($product['price']) ?></strong>
                <span class="muted"><?= $product['stock_quantity'] ? h($product['stock_quantity']) . ' in stock' : 'Out of stock' ?></span>
            </div>
        </article>
    <?php endforeach; ?>
</div>
