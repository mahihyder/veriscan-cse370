<?php

ini_set('session.use_strict_mode', '1');
session_name('VERISCANSESSION');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
]);
session_start();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; frame-ancestors 'none'; object-src 'none'");
if (isset($_SESSION['last_active']) && time() - $_SESSION['last_active'] > 28800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_active'] = time();
$_SESSION['mode'] ??= 'buyer';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

const PAYMENT_METHODS = ['bKash', 'Visa', 'Mastercard'];
const PAYMENT_STATUSES = ['Pending', 'Paid', 'Failed'];
const DELIVERY_STATUSES = ['Pending dispatch', 'In transit', 'Delivered'];
const INSPECTION_RESULTS = ['Passed', 'Failed', 'Needs review'];
const AUTHENTICITY_STATUSES = ['Verified', 'Unverified', 'Counterfeit'];

function product_art(string $title): string
{
    $art = [
        'Wireless Headphones' => 'headphones',
        '64 GB USB Drive' => 'usb',
        'Database Systems Textbook' => 'textbook',
        'SQL Practice Workbook' => 'workbook',
        'LED Desk Lamp' => 'lamp',
        'Wooden Book Stand' => 'stand',
    ];
    return 'catalog-' . ($art[$title] ?? 'other');
}

function query(PDO $pdo, string $sql, array $parameters = []): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money($value): string
{
    return '৳' . number_format((float) $value, 2);
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

// Bind each chat submission to its order and keep a limited retry history.
function create_chat_token(int $orderId): string
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['chat_tokens'][$token] = $orderId;
    if (count($_SESSION['chat_tokens']) > 40) {
        array_shift($_SESSION['chat_tokens']);
    }
    return $token;
}

function options(array $values, string $current = ''): void
{
    foreach ($values as $value) {
        $selected = $value === $current ? ' selected' : '';
        echo '<option value="' . h($value) . '"' . $selected . '>' . h($value) . '</option>';
    }
}

function positive_integer($value): int
{
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    if ($number === false) {
        throw new DomainException('Enter a positive whole number.');
    }
    return $number;
}

function input(string $name, int $maxLength, bool $required = true): string
{
    $value = $_POST[$name] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if (($required && $value === '') || mb_strlen($value) > $maxLength) {
        throw new DomainException('Check the required fields and their lengths.');
    }
    return $value;
}

function choice(string $name, array $allowed): string
{
    $value = input($name, 60);
    if (!in_array($value, $allowed, true)) {
        throw new DomainException('Choose one of the listed options.');
    }
    return $value;
}

function redirect_to(string $route, string $message = '', bool $error = false): void
{
    if ($message !== '') {
        $_SESSION['notice'] = ['message' => $message, 'error' => $error];
    }
    header('Location: index.php' . $route, true, 303);
    exit;
}
