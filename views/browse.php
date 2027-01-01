<?php
$categories = query($pdo, 'SELECT category_id, name FROM categories ORDER BY name')->fetchAll();
$category = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$search = is_string($_GET['q'] ?? '') ? mb_substr(trim($_GET['q'] ?? ''), 0, 100) : '';
$sort = is_string($_GET['sort'] ?? '') ? ($_GET['sort'] ?? '') : '';
$sortChoices = ['title' => 'p.title', 'price_asc' => 'p.price ASC, p.product_id', 'price_desc' => 'p.price DESC, p.product_id'];
if (!isset($sortChoices[$sort])) { $sort = 'title'; }
$products = query($pdo, "SELECT p.product_id, p.title, p.price, p.stock_quantity, c.name AS category
    FROM products p JOIN categories c ON c.category_id = p.category_id
    WHERE p.listing_status = 'Active' AND (? = 0 OR p.category_id = ?)
    AND (? = '' OR p.title LIKE ?)
    ORDER BY " . $sortChoices[$sort], [$category, $category, $search, '%' . $search . '%'])->fetchAll();
?>
<section class="discover-hero">
    <div class="hero-copy"><p class="market-eyebrow">A SECOND CHAPTER STARTS HERE</p><h1>Good things.<br>New beginnings.</h1><p>Books to get lost in. Tech to stay connected.<br>Little things that make a space your own.</p><a class="nav-signup" href="#catalog">Find your next favorite <span aria-hidden="true">↗</span></a></div>
    <img class="hero-photo" src="assets/auth-still-life.png" alt="Headphones, a camera and a book arranged on green display blocks">
</section>
<section id="catalog" class="catalog-section">
    <div class="page-heading"><div><p class="market-eyebrow">A LITTLE SOMETHING FOR YOU</p><h2><?= $search !== '' ? 'Finds for “' . h($search) . '”' : 'Explore the marketplace' ?></h2></div><span class="muted result-count"><?= count($products) ?> <?= count($products) === 1 ? 'find' : 'finds' ?></span></div>
    <form class="catalog-controls" method="get" action="index.php">
        <input type="hidden" name="page" value="browse">
        <label class="search-field"><span class="sr-only">Search products</span><input type="search" name="q" value="<?= h($search) ?>" placeholder="What are you looking for?" maxlength="100"></label>
        <label><span class="sr-only">Category</span><select name="category" aria-label="Category"><option value="0">All categories</option>
            <?php foreach ($categories as $row): ?><option value="<?= h($row['category_id']) ?>" <?= (int) $row['category_id'] === $category ? 'selected' : '' ?>><?= h($row['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label><span class="sr-only">Sort by</span><select name="sort" aria-label="Sort by"><option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Name A–Z</option><option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price, low to high</option><option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price, high to low</option></select></label>
        <button type="submit">Search</button>
    </form>
    <?php if (!$products): ?>
        <div class="panel empty-state"><h2>No finds just yet.</h2><p>Try a different search or explore all categories.</p><a class="quiet-link" href="index.php">Clear filters →</a></div>
    <?php endif; ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <a class="product-photo product-art <?= h(product_art($product['title'])) ?>" href="index.php?page=product&amp;id=<?= h($product['product_id']) ?>" aria-label="View <?= h($product['title']) ?>"><span class="photo-arrow" aria-hidden="true">↗</span></a>
                <div class="product-card-copy"><p class="muted card-category"><?= h($product['category']) ?></p><h2><a href="index.php?page=product&amp;id=<?= h($product['product_id']) ?>"><?= h($product['title']) ?></a></h2><div class="split"><strong><?= money($product['price']) ?></strong><span class="muted stock-label"><?= $product['stock_quantity'] ? h($product['stock_quantity']) . ' available' : 'Out of stock' ?></span></div></div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
