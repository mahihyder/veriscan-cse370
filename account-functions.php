<?php

function account_redirect(string $location): void
{
    header('Location: ' . $location, true, 303);
    exit;
}

function current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = query($pdo, 'SELECT u.user_id, u.name, u.email, sa.staff_id
        FROM users u LEFT JOIN staff_accounts sa ON sa.user_id = u.user_id
        WHERE u.user_id = ?', [$_SESSION['user_id']])->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    if (empty($user['staff_id'])) {
        $_SESSION['mode'] = 'buyer';
    }
    return $user ?: null;
}

function sign_in_user(PDO $pdo, int $userId): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => $userId,
        'mode' => 'buyer',
        'csrf' => bin2hex(random_bytes(32)),
        'last_active' => time(),
    ];
    query($pdo, 'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE user_id = ?', [$userId]);
}

function gmail_address(string $value): string
{
    $email = strtolower(trim($value));
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !preg_match('/@(gmail\.com|googlemail\.com)$/D', $email)) {
        throw new DomainException('Enter your Gmail address, such as name@gmail.com.');
    }
    return $email;
}

function consume_auth_attempt(PDO $pdo, string $action, string $email): void
{
    // Shared limits work across browser sessions and tabs.
    $buckets = [
        $action . ':ip:' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local') => 30,
        $action . ':email:' . hash('sha256', $email) => 8,
    ];
    foreach ($buckets as $bucket => $limit) {
        query($pdo, 'INSERT INTO auth_attempts (bucket) VALUES (?) ON DUPLICATE KEY UPDATE
            attempts = IF(window_started_at < CURRENT_TIMESTAMP - INTERVAL 15 MINUTE, 1, attempts + 1),
            window_started_at = IF(window_started_at < CURRENT_TIMESTAMP - INTERVAL 15 MINUTE,
                CURRENT_TIMESTAMP, window_started_at)', [$bucket]);
        $attempts = query($pdo, 'SELECT attempts FROM auth_attempts WHERE bucket = ?', [$bucket])->fetchColumn();
        if ($attempts > $limit) {
            throw new DomainException('Too many attempts. Please wait 15 minutes and try again.');
        }
    }
}
