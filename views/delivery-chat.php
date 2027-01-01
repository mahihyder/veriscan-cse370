<?php
$chatParticipant = (int) $currentUser['user_id'] === (int) $order['buyer_id']
    || (int) $currentUser['user_id'] === (int) ($order['delivery_user_id'] ?? 0);
$chatAssigned = !empty($order['delivery_user_id']);
?>
<section class="panel delivery-chat" id="delivery-chat" aria-labelledby="chat-title">
    <div class="split"><div><h2 id="chat-title">Delivery chat</h2><p class="muted"><?= $chatAssigned ? h($order['delivery_person_name']) . ' · Order #' . h($order['order_id']) : 'Your conversation will open once a courier account is assigned.' ?></p></div><span class="status-pill"><?= h($order['delivery_status']) ?></span></div>
    <?php if ($chatAssigned && $chatParticipant): ?>
        <?php
        $chatToken = bin2hex(random_bytes(16));
        $_SESSION['chat_tokens'][$chatToken] = (int) $order['order_id'];
        if (count($_SESSION['chat_tokens']) > 40) { array_shift($_SESSION['chat_tokens']); }
        ?>
        <div class="chat-widget" data-order="<?= h($order['order_id']) ?>" data-user="<?= h($currentUser['user_id']) ?>">
            <div class="chat-messages" aria-live="polite" aria-label="Delivery messages"><p class="chat-empty">Messages for this delivery will appear here.</p></div>
            <p class="chat-status" role="status"></p>
            <?php if ($order['delivery_status'] === 'In transit'): ?>
                <form class="chat-form" action="chat.php" method="post">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="order_id" value="<?= h($order['order_id']) ?>">
                    <input type="hidden" name="message_token" value="<?= h($chatToken) ?>">
                    <label class="sr-only" for="delivery-message">Message your delivery person</label>
                    <textarea id="delivery-message" name="message" maxlength="1000" rows="2" placeholder="Ask a question about your delivery…" required></textarea>
                    <button type="submit">Send</button>
                </form>
                <noscript><p>Enable JavaScript to use delivery chat.</p></noscript>
            <?php else: ?><p class="muted">Messages can be sent while the delivery is in transit.</p><?php endif; ?>
        </div>
    <?php elseif ($chatAssigned): ?><p>Replies are sent by the buyer and the assigned courier from their own accounts.</p>
    <?php endif; ?>
</section>
