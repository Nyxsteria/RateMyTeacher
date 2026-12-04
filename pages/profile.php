<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/../php/session.php';

if (($_SESSION['logged_in'] ?? false) !== true || (int) ($_SESSION['user_id'] ?? 0) < 1) {
    header('Location: login.html');
    exit;
}

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$user = null;
$error = '';

try {
    require __DIR__ . '/../php/db.php';
    $stmt = $pdo->prepare(
        'SELECT id, username, email, role, first_name, last_name, account_status
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['account_status'] !== 'Active') {
        $_SESSION = [];
        http_response_code(403);
        exit('This account is not active. Please contact support.');
    }
} catch (Throwable $e) {
    error_log('Account page load failed: ' . $e->getMessage());
    $error = 'Account details could not be loaded. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage your RateMyTeacher account details.">
    <link rel="stylesheet" href="../styles/styles.css">
    <link rel="stylesheet" href="../styles/role-page.css">
    <link rel="stylesheet" href="../styles/account.css">
    <script src="../scripts/account.js" defer></script>
    <title>Account settings | RateMyTeacher</title>
</head>
<body>
<header class="site-header">
    <nav class="top-nav" aria-label="Main navigation">
        <a class="brand" href="<?= ($user['role'] ?? '') === 'Admin' ? 'admin.php' : 'home.php' ?>">RateMyTeacher</a>
        <ul>
            <?php if (($user['role'] ?? '') === 'Admin'): ?>
                <li><a href="admin.php">Admin dashboard</a></li>
            <?php else: ?>
                <li><a href="home.php">Dashboard</a></li>
            <?php endif; ?>
            <li><a href="profile.php" aria-current="page">Account settings</a></li>
            <li><form action="../php/logout.php" method="post"><input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>"><button class="action-button secondary" type="submit">Log out</button></form></li>
        </ul>
    </nav>
</header>
<main class="dashboard-shell">
    <section class="dashboard-heading">
        <span class="section-label">Account</span>
        <h1>Account settings</h1>
        <p>Update your name, username, email address, or password.</p>
    </section>
    <?php if ($error !== ''): ?><p class="notice" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><p class="account-success" role="status">Your account details have been updated.</p><?php endif; ?>
    <?php if ($user): ?>
    <section class="dashboard-card account-card" aria-labelledby="account-heading">
        <h2 id="account-heading">Your details</h2>
        <p class="account-hint">For your security, enter your current password before saving any changes. Leave the new password fields blank if you are not changing it.</p>
        <form id="account-form" class="dashboard-form" action="../php/update-account.php" method="post">
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $_SESSION['csrf_token']) ?>">
            <label for="first-name">First name
                <input id="first-name" name="first_name" type="text" autocomplete="given-name" maxlength="100" value="<?= $escape((string) $user['first_name']) ?>" required>
            </label>
            <label for="last-name">Last name
                <input id="last-name" name="last_name" type="text" autocomplete="family-name" maxlength="100" value="<?= $escape((string) $user['last_name']) ?>" required>
            </label>
            <label for="username">Username
                <input id="username" name="username" type="text" autocomplete="username" maxlength="50" pattern="[A-Za-z0-9._-]+" value="<?= $escape((string) $user['username']) ?>" required>
            </label>
            <label for="email">Email address
                <input id="email" name="email" type="email" autocomplete="email" maxlength="255" value="<?= $escape((string) $user['email']) ?>" required>
            </label>
            <label for="current-password">Current password
                <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
            </label>
            <label for="new-password">New password <span class="account-hint">(optional; at least 8 characters)</span>
                <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="8">
            </label>
            <label for="confirm-password">Confirm new password
                <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="8">
            </label>
            <button id="save-account" class="action-button" type="submit">Save account details</button>
            <p id="account-message" class="form-message" role="status" aria-live="polite"></p>
        </form>
    </section>
    <?php endif; ?>
</main>
</body>
</html>
