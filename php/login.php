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
$role = trim((string) ($_POST['role'] ?? 'Student'));

if ($email === '' || $password === '') {
    jsonRespond(400, ['success' => false, 'message' => 'Email address and password are required.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}
if (!in_array($role, ['Student', 'Teacher'], true)) {
    jsonRespond(400, ['success' => false, 'message' => 'Invalid account type.']);
}

try {
    require __DIR__ . '/db.php';

    $stmt = $pdo->prepare(
        'SELECT id, first_name, username, email, password, role, account_status
         FROM users
         WHERE email = ? AND role = ? AND account_status = ?
         LIMIT 1'
    );
    $stmt->execute([$email, $role, 'Active']);
    $user = $stmt->fetch();

    // Only accept recognized password hashes. This prevents a plaintext,
    // empty, truncated, or otherwise malformed database value from being
    // treated as a valid credential. Such accounts must reset their password.
    $storedHash = is_array($user) && is_string($user['password'] ?? null)
        ? $user['password']
        : '';
    $hashInfo = $storedHash !== '' ? password_get_info($storedHash) : ['algo' => null];
    $hasValidHash = isset($hashInfo['algo']) && $hashInfo['algo'] !== null;

    if (!$user || !$hasValidHash || !password_verify($password, $storedHash)) {
        jsonRespond(401, ['success' => false, 'message' => 'Email address, password or account type is incorrect.']);
    }

    session_regenerate_id(true);
    $_SESSION['logged_in'] = true;
    $_SESSION['first_name'] = (string) $user['first_name'];
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    jsonRespond(200, [
        'success' => true,
        'message' => 'Signed in successfully.',
        'redirect' => '../pages/home.php',
    ]);
} catch (Throwable $e) {
    error_log('Login request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to sign in right now. Check the server database configuration.']);
}
