<?php

$token = $_POST['csrf'] ?? '';
if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    http_response_code(403);
    exit('This form has expired. Reload the page and try again.');
}

$returnPage = '';
try {
    $action = input('action', 30);
    if ($action === 'switch_mode') {
        if (empty($currentUser['staff_id'])) {
            throw new DomainException('Staff access is required for this action.');
        }
        $_SESSION['mode'] = choice('mode', ['buyer', 'staff']);
        session_regenerate_id(true);
        redirect_to('');
    }

    if ($isStaff) {
        require __DIR__ . '/staff-actions.php';
    } else {
        require __DIR__ . '/buyer-actions.php';
    }
} catch (DomainException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    redirect_to($returnPage, $error->getMessage(), true);
} catch (PDOException $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($error->getMessage());
    $message = ($error->errorInfo[1] ?? null) === 1062
        ? 'That email or tracking number is already assigned.'
        : 'The database could not save the change. Please try again.';
    redirect_to($returnPage, $message, true);
}
