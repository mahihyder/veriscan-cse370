<?php

require __DIR__ . '/common.php';
require __DIR__ . '/account-functions.php';
$csrf = $_POST['csrf'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
    http_response_code(403);
    exit('Reload the page and use the sign-out button.');
}
$_SESSION = [];
session_regenerate_id(true);
account_redirect('auth.php');
