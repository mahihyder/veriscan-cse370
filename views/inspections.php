<?php
$products = query($pdo, 'SELECT product_id, title FROM products ORDER BY title')->fetchAll();
$inspections = query($pdo, 'SELECT i.*, p.title AS product, s.name AS inspector
    FROM inspections i JOIN products p ON p.product_id = i.product_id
    JOIN staff s ON s.staff_id = i.staff_id ORDER BY i.inspection_id DESC')->fetchAll();
?>
<h1>Product inspections</h1>
<section class="panel narrow" aria-labelledby="new-inspection">
    <h2 id="new-inspection">Record an inspection</h2>
    <?php if ($products): ?>
        <form method="post" action="index.php">
            <?php csrf_field(); ?>
            <input type="hidden" name="action" value="inspection_save">
            <div class="fields">
                <label>Product
                    <select name="product_id" required>
                        <option value="">Choose a product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= h($product['product_id']) ?>"><?= h($product['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Result <select name="result"><?php options(INSPECTION_RESULTS, 'Needs review'); ?></select></label>
                <label>Authenticity <select name="authenticity"><?php options(AUTHENTICITY_STATUSES, 'Unverified'); ?></select></label>
                <label class="wide">Remarks <textarea name="remarks" maxlength="500"></textarea></label>
            </div>
            <button type="submit">Record inspection</button>
        </form>
    <?php else: ?>
        <p>No products are available for inspection.</p>
    <?php endif; ?>
</section>
<h2>Inspection history</h2>
<?php if (!$inspections): ?>
    <p>No inspections recorded yet.</p>
<?php endif; ?>
<?php foreach ($inspections as $inspection): ?>
    <article class="panel">
        <h3><?= h($inspection['product']) ?></h3>
        <p><?= h($inspection['result']) ?> · <?= h($inspection['authenticity_status']) ?></p>
        <p class="muted">Inspected by <?= h($inspection['inspector']) ?> on <?= h($inspection['inspection_date']) ?></p>
        <?php if ($inspection['remarks'] !== ''): ?><p><?= h($inspection['remarks']) ?></p><?php endif; ?>
        <details>
            <summary>Edit inspection</summary>
            <form method="post" action="index.php">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="inspection_save">
                <input type="hidden" name="inspection_id" value="<?= h($inspection['inspection_id']) ?>">
                <div class="fields">
                    <label>Result <select name="result"><?php options(INSPECTION_RESULTS, $inspection['result']); ?></select></label>
                    <label>Authenticity <select name="authenticity"><?php options(AUTHENTICITY_STATUSES, $inspection['authenticity_status']); ?></select></label>
                    <label class="wide">Remarks <textarea name="remarks" maxlength="500"><?= h($inspection['remarks']) ?></textarea></label>
                </div>
                <button type="submit">Save inspection</button>
            </form>
        </details>
    </article>
<?php endforeach; ?>
