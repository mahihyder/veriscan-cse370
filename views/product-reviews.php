<?php
$productId = (int) $product['product_id'];
$reviewSummary = query($pdo, 'SELECT COUNT(*) AS review_count, AVG(rating) AS average_rating
    FROM product_reviews WHERE product_id = ?', [$productId])->fetch();
$reviews = query($pdo, 'SELECT r.rating, r.comment, r.created_at, r.updated_at, u.name
    FROM product_reviews r JOIN users u ON u.user_id = r.buyer_id
    WHERE r.product_id = ? ORDER BY r.updated_at DESC, r.review_id DESC LIMIT 20', [$productId])->fetchAll();
$ownReview = false;
$canReview = false;
if ($currentUser && !$isStaff) {
    $ownReview = query($pdo, 'SELECT rating, comment FROM product_reviews WHERE product_id = ? AND buyer_id = ?',
        [$productId, $buyerId])->fetch();
    $canReview = (bool) query($pdo, "SELECT 1 FROM order_items oi JOIN orders o ON o.order_id = oi.order_id
        WHERE oi.product_id = ? AND o.buyer_id = ? AND o.payment_status = 'Paid' LIMIT 1",
        [$productId, $buyerId])->fetchColumn();
}
$reviewCount = (int) $reviewSummary['review_count'];
?>
<section class="product-reviews" id="reviews" aria-labelledby="reviews-title">
    <div class="page-heading">
        <div>
            <p class="market-eyebrow">FROM OUR BUYERS</p>
            <h2 id="reviews-title">Ratings & reviews</h2>
        </div>
        <div class="review-summary">
            <?php if ($reviewCount): ?>
                <strong><?= number_format((float) $reviewSummary['average_rating'], 1) ?><span> / 5</span></strong>
                <span><?= $reviewCount ?> <?= $reviewCount === 1 ? 'review' : 'reviews' ?></span>
            <?php else: ?>
                <span>No ratings yet</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="reviews-layout">
        <div class="review-list">
            <?php if (!$reviews): ?>
                <div class="panel review-empty">
                    <span class="review-stars" aria-hidden="true">☆☆☆☆☆</span>
                    <h3>Be the first to share your experience</h3>
                    <p>Your review helps other buyers choose.</p>
                </div>
            <?php else: ?>
                <?php if ($reviewCount > 20): ?><p class="muted">Showing the 20 most recently updated reviews.</p><?php endif; ?>
                <?php foreach ($reviews as $review): ?>
                    <article class="panel customer-review">
                        <div class="split">
                            <strong><?= h($review['name']) ?></strong>
                            <span class="verified-purchase">Verified purchase</span>
                        </div>
                        <div class="review-meta">
                            <span class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                            <time datetime="<?= h(substr($review['updated_at'], 0, 10)) ?>"><?= h(substr($review['updated_at'], 0, 10)) ?></time>
                        </div>
                        <p class="review-comment"><?= h($review['comment']) ?></p>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <aside class="panel review-compose">
            <h3><?= $ownReview ? 'Edit your review' : 'Share your experience' ?></h3>
            <?php if ($canReview): ?>
                <p>How was this item? Tell other buyers what you think.</p>
                <form method="post" action="index.php">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="action" value="review_save">
                    <input type="hidden" name="product_id" value="<?= $productId ?>">
                    <fieldset class="star-picker">
                        <legend>Your rating</legend>
                        <?php for ($star = 1; $star <= 5; $star++): ?>
                            <label>
                                <input type="radio" name="rating" value="<?= $star ?>" required <?= (int) ($ownReview['rating'] ?? 0) === $star ? 'checked' : '' ?>>
                                <span><?= $star ?> ★</span>
                            </label>
                        <?php endfor; ?>
                    </fieldset>
                    <label for="review-comment">Your review</label>
                    <textarea id="review-comment" name="comment" rows="4" maxlength="1000" placeholder="What did you like? What could be better?" required><?= h($ownReview['comment'] ?? '') ?></textarea>
                    <small>Up to 1,000 characters. Your name appears with your review.</small>
                    <button type="submit"><?= $ownReview ? 'Update review' : 'Publish review' ?></button>
                </form>
            <?php elseif (!$currentUser): ?>
                <p>Sign in and purchase this item to leave a rating and review.</p>
                <a class="nav-signup" href="auth.php">Sign in</a>
            <?php else: ?>
                <p>You can review this item after completing its payment.</p>
            <?php endif; ?>
        </aside>
    </div>
</section>
