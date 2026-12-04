<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/session.php';
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    jsonRespond(405, ['success' => false, 'message' => 'Invalid request.']);
}
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token'])) {
    jsonRespond(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address and password.']);
}

try {
    require __DIR__ . '/db.php';
    $stmt = $pdo->prepare(
        "SELECT id, first_name, username, email, password
         FROM users WHERE email = ? AND role = 'Admin' AND account_status = 'Active' LIMIT 1"
    );
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    $storedHash = is_array($admin) && is_string($admin['password'] ?? null) ? $admin['password'] : '';
    $hashInfo = $storedHash !== '' ? password_get_info($storedHash) : ['algo' => null];
    if (!$admin || !isset($hashInfo['algo']) || $hashInfo['algo'] === null || !password_verify($password, $storedHash)) {
        jsonRespond(401, ['success' => false, 'message' => 'Email address or password is incorrect.']);
    }

    session_regenerate_id(true);
    $_SESSION['logged_in'] = true;
    $_SESSION['first_name'] = (string) $admin['first_name'];
    $_SESSION['user_id'] = (int) $admin['id'];
    $_SESSION['username'] = (string) $admin['username'];
    $_SESSION['email'] = (string) $admin['email'];
    $_SESSION['role'] = 'Admin';
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    jsonRespond(200, ['success' => true, 'message' => 'Signed in successfully.', 'redirect' => '../pages/admin.php']);
} catch (Throwable $e) {
    error_log('Administrator sign-in failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to sign in right now. Check the server database configuration.']);
}
