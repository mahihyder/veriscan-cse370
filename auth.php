<?php

require __DIR__ . '/common.php';
require __DIR__ . '/account-functions.php';
$signup = ($_GET['mode'] ?? '') === 'signup';
$error = '';
$values = ['name' => '', 'email' => ''];

try {
    require __DIR__ . '/database.php';
    if (current_user($pdo)) {
        account_redirect('index.php');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrf = $_POST['csrf'] ?? '';
        if (!is_string($csrf) || !hash_equals($_SESSION['csrf'], $csrf)) {
            throw new DomainException('Your form expired. Please try again.');
        }
        $values['email'] = input('email', 254);
        $values['name'] = $signup ? input('name', 100) : '';
        $email = gmail_address($values['email']);
        consume_auth_attempt($pdo, $signup ? 'signup' : 'signin', $email);
        $password = $_POST['password'] ?? '';
        if (!is_string($password)) {
            throw new DomainException('Enter your password.');
        }
        if ($signup) {
            if (mb_strlen($values['name']) < 2) {
                throw new DomainException('Enter your full name using at least two characters.');
            }
            if (mb_strlen($password) < 10 || strlen($password) > 72) {
                throw new DomainException('Choose a password of at least 10 characters, up to 72 bytes.');
            }
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            // A new account and its Buyer subtype are created together.
            $pdo->beginTransaction();
            query($pdo, 'INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)',
                [$values['name'], $email, '', $hash]);
            $userId = (int) $pdo->lastInsertId();
            query($pdo, 'INSERT INTO buyers (user_id) VALUES (?)', [$userId]);
            $pdo->commit();
        } else {
            $user = query($pdo, 'SELECT user_id, password_hash FROM users WHERE email = ?', [$email])->fetch();
            // Always perform a hash check, including for an unknown account.
            $hash = $user['password_hash'] ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (strlen($password) > 72 || !password_verify($password, $hash) || empty($user['password_hash'])) {
                throw new DomainException('The email or password is incorrect. Please try again.');
            }
            $userId = (int) $user['user_id'];
            if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12])) {
                query($pdo, 'UPDATE users SET password_hash = ? WHERE user_id = ?',
                    [password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]), $userId]);
            }
        }
        $afterLogin = $_SESSION['after_login'] ?? 'index.php';
        sign_in_user($pdo, $userId);
        account_redirect(in_array($afterLogin, ['index.php?page=cart', 'index.php?page=orders'], true) ? $afterLogin : 'index.php');
    }
} catch (DomainException $exception) {
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (($exception->errorInfo[1] ?? null) === 1062) {
        $error = 'An account already uses that address. Sign in with your VeriScan password.';
    } else {
        error_log($exception->getMessage());
        http_response_code(503);
        $error = 'We could not connect right now. Please try again shortly.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $signup ? 'Create your account' : 'Welcome back' ?> · VeriScan</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
    <link rel="stylesheet" href="auth.css?v=<?= filemtime(__DIR__ . '/auth.css') ?>">
    <script src="auth.js?v=<?= filemtime(__DIR__ . '/auth.js') ?>" defer></script>
</head>
<body>
<main class="auth-layout">
    <section class="auth-main" aria-labelledby="auth-title">
        <a class="auth-brand" href="index.php"><span class="brand-mark" aria-hidden="true">v</span>veriscan<span class="brand-dot">.</span></a>
        <div class="auth-form-wrap">
            <p class="eyebrow">GOOD FINDS. FRESH STARTS.</p>
            <h1 id="auth-title"><?= $signup ? 'Your next find<br>starts here.' : 'Good to see<br>you again.' ?></h1>
            <p class="intro"><?= $signup ? 'Create your account and make room for something new.' : 'Sign in to pick up where you left off.' ?></p>
            <form method="post" action="auth.php<?= $signup ? '?mode=signup' : '' ?>">
                <?php csrf_field(); ?>
                <?php if ($error !== ''): ?><p class="auth-error" role="alert"><?= h($error) ?></p><?php endif; ?>
                <?php if ($signup): ?>
                    <label for="name">Full name</label>
                    <input id="name" name="name" value="<?= h($values['name']) ?>" autocomplete="name" minlength="2" maxlength="100" placeholder="Your name" required>
                <?php endif; ?>
                <label for="email">Gmail address</label>
                <input id="email" type="email" name="email" value="<?= h($values['email']) ?>" autocomplete="email" maxlength="254" placeholder="you@gmail.com" required>
                <label for="password"><?= $signup ? 'Create a password' : 'Password' ?></label>
                <div class="password-field">
                    <input id="password" name="password" type="password" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>" <?= $signup ? 'minlength="10"' : '' ?> maxlength="72" aria-describedby="password-help" placeholder="<?= $signup ? 'At least 10 characters' : 'Your VeriScan password' ?>" required>
                    <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false">Show</button>
                </div>
                <p class="field-help" id="password-help"><?= $signup ? 'Choose a new password just for your VeriScan account.' : 'Use the password you created for VeriScan.' ?></p>
                <button class="auth-submit" type="submit"><?= $signup ? 'Create account' : 'Sign in' ?><span aria-hidden="true">↗</span></button>
            </form>
            <p class="auth-switch"><?= $signup ? 'Already part of VeriScan?' : 'New around here?' ?> <a href="auth.php<?= $signup ? '' : '?mode=signup' ?>"><?= $signup ? 'Sign in' : 'Create an account' ?></a></p>
            <a class="browse-link" href="index.php">Explore the marketplace <span aria-hidden="true">→</span></a>
        </div>
        <footer class="auth-footer">A little less waste. A lot more possibility.</footer>
    </section>
    <aside class="auth-story" aria-label="Give great things a second chapter">
        <div class="story-copy"><p class="story-eyebrow">THE NEXT CHAPTER LOOKS GOOD.</p><h2>Great things deserve<br>a second story.</h2><p>Discover everyday essentials.<br>Make someone’s old favorite your new one.</p></div>
        <img src="assets/auth-still-life.png" alt="Carefully arranged headphones, a camera, and a book" class="story-image">
        <div class="story-bottom"><span>Buy thoughtfully. Sell simply.</span><span aria-hidden="true">↗</span></div>
    </aside>
</main>
</body>
</html>
