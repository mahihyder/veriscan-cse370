<?php

require __DIR__ . '/common.php';
require __DIR__ . '/account-functions.php';
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/database.php';
    $user = current_user($pdo);
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Sign in again to continue this conversation.']);
        exit;
    }
    $posting = $_SERVER['REQUEST_METHOD'] === 'POST';
    $orderId = positive_integer($posting ? ($_POST['order_id'] ?? null) : ($_GET['order_id'] ?? null));
    if ($posting) {
        $csrf = $_POST['csrf'] ?? '';
        if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
            throw new DomainException('Your form expired. Reload this order and try again.');
        }
        $pdo->beginTransaction();
    }
    $order = query($pdo, 'SELECT order_id, buyer_id, delivery_user_id, delivery_status FROM orders
        WHERE order_id = ? AND (buyer_id = ? OR delivery_user_id = ?)' . ($posting ? ' FOR UPDATE' : ''),
        [$orderId, $user['user_id'], $user['user_id']])->fetch();
    if (!$order || !$order['delivery_user_id']) {
        throw new DomainException('This delivery conversation is unavailable.');
    }
    $canSend = $order['delivery_status'] === 'In transit';
    if ($posting) {
        if (!$canSend) {
            throw new DomainException('Messages can be sent while this delivery is in transit.');
        }
        $token = input('message_token', 32);
        if (!preg_match('/^[a-f0-9]{32}$/D', $token) || ($_SESSION['chat_tokens'][$token] ?? null) !== $orderId) {
            throw new DomainException('Reload this order before sending a message.');
        }
        $body = input('message', 1000);
        $existing = query($pdo, 'SELECT message_id FROM delivery_messages WHERE message_token = ? AND order_id = ? AND sender_id = ?',
            [$token, $orderId, $user['user_id']])->fetchColumn();
        if (!$existing) {
            $recent = query($pdo, 'SELECT COUNT(*) FROM delivery_messages WHERE sender_id = ? AND order_id = ?
                AND sent_at > CURRENT_TIMESTAMP - INTERVAL 1 MINUTE', [$user['user_id'], $orderId])->fetchColumn();
            if ($recent >= 30) {
                throw new DomainException('Please wait a minute before sending more messages.');
            }
            $role = (int) $order['buyer_id'] === (int) $user['user_id'] ? 'buyer' : 'courier';
            query($pdo, 'INSERT INTO delivery_messages (order_id, sender_id, sender_role, body, message_token)
                VALUES (?, ?, ?, ?, ?)', [$orderId, $user['user_id'], $role, $body, $token]);
        }
        $pdo->commit();
        // The next request uses a fresh token. Replaying this request remains safe.
        $nextToken = bin2hex(random_bytes(16));
        $_SESSION['chat_tokens'][$nextToken] = $orderId;
        if (count($_SESSION['chat_tokens']) > 40) { array_shift($_SESSION['chat_tokens']); }
        echo json_encode(['ok' => true, 'next_token' => $nextToken]);
        exit;
    }
    $after = filter_var($_GET['after'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
    $messages = query($pdo, 'SELECT m.message_id, m.sender_id, u.name AS sender_name, m.sender_role, m.body, m.sent_at
        FROM delivery_messages m JOIN users u ON u.user_id = m.sender_id
        WHERE m.order_id = ? AND m.message_id > ? ORDER BY m.message_id LIMIT 100', [$orderId, $after])->fetchAll();
    echo json_encode(['messages' => $messages, 'can_send' => $canSend]);
} catch (DomainException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(403);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log($exception->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'The conversation could not be updated. Please try again.']);
}
