<?php
$chatParticipant = (int) $currentUser['user_id'] === (int) $order['buyer_id']
    || (int) $currentUser['user_id'] === (int) ($order['delivery_user_id'] ?? 0);
$chatAssigned = !empty($order['delivery_user_id']);
$chatActive = $order['delivery_status'] === 'In transit';
$chatDelivered = $order['delivery_status'] === 'Delivered';
$partnerName = $isDelivery ? $order['buyer'] : ($order['delivery_person_name'] ?: 'Your delivery partner');
$partnerRole = $isDelivery ? 'Customer' : 'Delivery partner';
$partnerInitial = strtoupper(substr($partnerName, 0, 1));
$deliveryHeading = $chatActive ? 'Your order is on the way'
    : ($chatDelivered ? 'Delivered to your door' : 'Getting your order ready');
$suggestedMessages = $isDelivery
    ? ['I am on my way.', 'I have arrived at the gate.', 'Could you share a nearby landmark?']
    : ['Where are you now?', 'Please call when you arrive.', 'I am waiting at the gate.'];
?>
<section class="panel delivery-chat dispatch-chat" id="delivery-chat" aria-labelledby="chat-title">
    <aside class="dispatch-context">
        <p class="dispatch-eyebrow">YOUR DELIVERY</p>
        <h2><?= h($deliveryHeading) ?></h2>
        <p class="dispatch-description">
            <?= $chatActive
                ? 'Stay in touch with your delivery partner for a smooth handover.'
                : 'Follow this order and keep your delivery conversation in one place.' ?>
        </p>

        <div class="dispatch-route" aria-label="Delivery progress">
            <div class="route-stop complete">
                <span></span>
                <div>
                    <strong>Order confirmed</strong>
                    <small>Order #<?= h($order['order_id']) ?></small>
                </div>
            </div>
            <div class="route-stop <?= $chatAssigned ? 'complete' : '' ?>">
                <span></span>
                <div>
                    <strong>Delivery partner assigned</strong>
                    <small><?= $chatAssigned ? h($order['delivery_person_name']) : 'Waiting for assignment' ?></small>
                </div>
            </div>
            <div class="route-stop <?= $chatActive ? 'current' : ($chatDelivered ? 'complete' : '') ?>">
                <span></span>
                <div>
                    <strong><?= h($order['delivery_status']) ?></strong>
                    <small><?= $chatActive ? 'Message your partner below' : 'We will keep this status updated' ?></small>
                </div>
            </div>
        </div>

        <div class="dispatch-destination">
            <span class="dispatch-eyebrow">DELIVERING TO</span>
            <p><?= h($order['delivery_address']) ?></p>
        </div>
        <div class="dispatch-tracking">
            <span>Tracking ID</span>
            <strong><?= h($order['tracking_number'] ?: 'Awaiting assignment') ?></strong>
        </div>
        <p class="dispatch-demo-note">Classroom demo · delivery is simulated.</p>
    </aside>

    <div class="dispatch-conversation">
        <header class="courier-profile">
            <span class="courier-avatar" aria-hidden="true"><?= h($chatAssigned ? $partnerInitial : '?') ?></span>
            <div class="courier-identity">
                <p><?= h($partnerRole) ?></p>
                <h2 id="chat-title"><?= $chatAssigned ? h($partnerName) : 'Delivery chat' ?></h2>
                <span class="courier-state">
                    <i aria-hidden="true"></i>
                    <?= $chatActive ? 'Delivery in progress' : h($order['delivery_status']) ?>
                </span>
            </div>
            <span class="courier-order">#<?= h($order['order_id']) ?></span>
        </header>

        <?php if ($chatAssigned && $chatParticipant): ?>
            <?php $chatToken = create_chat_token((int) $order['order_id']); ?>
            <div class="chat-widget" data-order="<?= h($order['order_id']) ?>" data-user="<?= h($currentUser['user_id']) ?>">
                <p class="chat-service-note">
                    Delivery chat · <?= $chatActive ? 'Messages refresh automatically' : 'Conversation history' ?>
                </p>
                <div class="chat-messages" role="log" aria-live="polite" aria-label="Delivery messages">
                    <div class="chat-empty">
                        <span class="empty-chat-icon" aria-hidden="true">↗</span>
                        <strong>Keep your delivery moving</strong>
                        <p>Share a landmark or ask a question.<br>Your conversation starts here.</p>
                    </div>
                </div>

                <?php if ($chatActive): ?>
                    <div class="chat-quick-replies" aria-label="Suggested messages">
                        <?php foreach ($suggestedMessages as $suggestion): ?>
                            <button type="button" class="quick-reply" data-message="<?= h($suggestion) ?>">
                                <?= h($suggestion) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="chat-status" role="status"></p>

                <?php if ($chatActive): ?>
                    <form class="chat-form" action="chat.php" method="post">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="order_id" value="<?= h($order['order_id']) ?>">
                        <input type="hidden" name="message_token" value="<?= h($chatToken) ?>">
                        <label class="sr-only" for="delivery-message">Message your delivery person</label>
                        <textarea id="delivery-message" name="message" maxlength="1000" rows="1" placeholder="Write a message…" required></textarea>
                        <button type="submit" aria-label="Send message">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m5 12 14-7-4 14-3-6-7-1Z"/>
                                <path d="m12 13 7-8"/>
                            </svg>
                        </button>
                    </form>
                    <p class="chat-compose-hint">Enter to send · Shift + Enter for a new line</p>
                    <noscript><p>Enable JavaScript to use delivery chat.</p></noscript>
                <?php else: ?>
                    <p class="chat-closed">This conversation is read-only. Messages can be sent while the delivery is in transit.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($chatAssigned): ?>
            <p class="chat-closed">Replies are sent by the buyer and the assigned courier from their own accounts.</p>
        <?php else: ?>
            <p class="chat-closed">Your conversation will open once a courier account is assigned.</p>
        <?php endif; ?>
    </div>
</section>
