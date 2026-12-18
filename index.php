<?php

require __DIR__ . '/common.php';

try {
    require __DIR__ . '/database.php';
    $buyerId = query($pdo, 'SELECT b.user_id FROM buyers b JOIN users u ON u.user_id = b.user_id WHERE u.email = ?',
        ['buyer@veriscan.test'])->fetchColumn();
    if (!$buyerId) {
        throw new RuntimeException('The sample buyer has not been created.');
    }
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    exit('VeriScan could not open the demo database. Start XAMPP MySQL and import schema.sql and seed.sql.');
}

$isStaff = $_SESSION['mode'] === 'staff';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/actions.php';
}

$page = $_GET['page'] ?? ($isStaff ? 'orders' : 'browse');
$pages = $isStaff
    ? ['orders' => 'Orders', 'inspections' => 'Inspections', 'staff' => 'Staff']
    : ['browse' => 'Browse', 'product' => 'Product details', 'cart' => 'Cart', 'orders' => 'My orders'];
if (!is_string($page) || !isset($pages[$page])) {
    http_response_code(404);
    $page = 'missing';
    $pages[$page] = 'Page unavailable';
}
$notice = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pages[$page]) ?> | VeriScan</title>
    <link rel="stylesheet" href="style.css">
    <script src="app.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container header-row">
        <a class="brand" href="index.php">VeriScan</a>
        <nav aria-label="Main navigation">
            <?php foreach ($pages as $key => $label): ?>
                <?php if (in_array($key, ['product', 'missing'], true)) { continue; } ?>
                <a href="index.php?page=<?= h($key) ?>" <?= ($key === $page || ($key === 'browse' && $page === 'product')) ? 'class="current"' : '' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="post" action="index.php" class="mode">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="switch_mode">
            <input type="hidden" name="mode" value="<?= $isStaff ? 'buyer' : 'staff' ?>">
            <small><?= $isStaff ? 'Staff view' : 'Buyer view' ?></small>
            <button class="secondary" type="submit">Switch to <?= $isStaff ? 'buyer' : 'staff' ?></button>
        </form>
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
</body>
</html>
