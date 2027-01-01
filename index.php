<?php

require __DIR__ . '/common.php';
require __DIR__ . '/account-functions.php';

try {
    require __DIR__ . '/database.php';
    $currentUser = current_user($pdo);
    $buyerId = $currentUser['user_id'] ?? null;
    $cartCount = $buyerId ? (int) query($pdo, 'SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE buyer_id = ?', [$buyerId])->fetchColumn() : 0;
    $deliveryCount = $buyerId ? (int) query($pdo, 'SELECT COUNT(*) FROM orders WHERE delivery_user_id = ?', [$buyerId])->fetchColumn() : 0;
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    exit('VeriScan is temporarily unavailable. Please try again shortly.');
}

$isStaff = !empty($currentUser['staff_id']) && $_SESSION['mode'] === 'staff';
if (!$currentUser && ($_SERVER['REQUEST_METHOD'] === 'POST' || in_array($_GET['page'] ?? '', ['cart', 'checkout', 'orders', 'payment', 'deliveries'], true))) {
    $_SESSION['after_login'] = 'index.php?page=' . (in_array($_GET['page'] ?? '', ['orders', 'payment'], true) ? 'orders' : 'cart');
    account_redirect('auth.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/actions.php';
}

$page = $_GET['page'] ?? ($isStaff ? 'orders' : 'browse');
$pages = $isStaff
    ? ['orders' => 'Orders', 'inspections' => 'Inspections', 'staff' => 'Staff']
    : ['browse' => 'Discover', 'product' => 'Product details', 'cart' => 'Cart', 'checkout' => 'Checkout', 'orders' => 'My orders', 'payment' => 'Demo payment', 'deliveries' => 'Deliveries'];
if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    $page = 'missing';
    $pages[$page] = 'Page unavailable';
}
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);
$showDeliveryChat = in_array($page, ['orders', 'deliveries'], true);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pages[$page]) ?> | VeriScan</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <script src="app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>" defer></script>
    <?php if ($showDeliveryChat): ?>
        <link rel="stylesheet" href="delivery-chat.css?v=<?= filemtime(__DIR__ . '/delivery-chat.css') ?>">
        <script src="chat.js?v=<?= filemtime(__DIR__ . '/chat.js') ?>" defer></script>
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="index.php">veriscan<span class="logo-dot">.</span></a>
        <form class="header-search" method="get" action="index.php"><input type="hidden" name="page" value="browse"><label class="sr-only" for="site-search">Search VeriScan</label><input id="site-search" name="q" type="search" maxlength="100" placeholder="Search products on VeriScan" value="<?= h(is_string($_GET['q'] ?? '') ? ($_GET['q'] ?? '') : '') ?>"><button type="submit">Search</button></form>
        <nav aria-label="Main navigation">
            <?php foreach ($pages as $key => $label): ?>
                <?php if (in_array($key, ['product', 'missing', 'payment', 'checkout'], true) || ($key === 'deliveries' && !$deliveryCount)) { continue; } ?>
                <a href="index.php?page=<?= h($key) ?>" <?= ($key === $page || ($key === 'browse' && $page === 'product')) ? 'class="current"' : '' ?>><?= h($label) ?><?php if ($key === 'cart' && $cartCount): ?> <span class="cart-count"><?= $cartCount ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="account-nav">
            <?php if ($currentUser): ?>
                <?php if (!empty($currentUser['staff_id'])): ?>
                    <form method="post" action="index.php">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="action" value="switch_mode">
                        <input type="hidden" name="mode" value="<?= $isStaff ? 'buyer' : 'staff' ?>">
                        <button class="secondary" type="submit"><?= $isStaff ? 'Marketplace' : 'Staff workspace' ?></button>
                    </form>
                <?php endif; ?>
                <span class="account-name"><?= h($currentUser['name']) ?></span>
                <form method="post" action="logout.php">
                    <?php csrf_field(); ?>
                    <button class="secondary" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <a class="nav-signin" href="auth.php">Sign in</a>
                <a class="nav-signup" href="auth.php?mode=signup">Create account <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container">
    <?php if ($notice): ?>
        <p class="notice <?= $notice['error'] ? 'error' : '' ?>" role="status"><?= h($notice['message']) ?></p>
    <?php endif; ?>
    <?php if ($page === 'missing'): ?>
        <h1>Page unavailable</h1>
        <p><a href="index.php">Return to the demo</a></p>
    <?php else: ?>
        <?php require __DIR__ . '/views/' . $page . '.php'; ?>
    <?php endif; ?>
</main>
<footer class="market-footer container"><a class="brand" href="index.php">veriscan.</a><span>Find something worth keeping.</span></footer>
</body>
</html>
