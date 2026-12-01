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

$firstName = trim((string) ($_POST['first_name'] ?? ''));
$lastName = trim((string) ($_POST['last_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$role = trim((string) ($_POST['role'] ?? 'Student'));

$length = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
    jsonRespond(400, ['success' => false, 'message' => 'All fields are required.']);
}
if ($length($firstName) > 100 || $length($lastName) > 100) {
    jsonRespond(400, ['success' => false, 'message' => 'Names must be 100 characters or fewer.']);
}
if (!preg_match('/^[\p{L}][\p{L}\p{M} .\x27-]*$/u', $firstName) ||
    !preg_match('/^[\p{L}][\p{L}\p{M} .\x27-]*$/u', $lastName)) {
    jsonRespond(400, ['success' => false, 'message' => 'Please enter valid first and last names.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 255) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}
if (!in_array($role, ['Student', 'Teacher'], true)) {
    jsonRespond(400, ['success' => false, 'message' => 'Invalid account type.']);
}
if ($length($password) < 8) {
    jsonRespond(400, ['success' => false, 'message' => 'Password must be at least 8 characters.']);
}

try {
    require __DIR__ . '/db.php';

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        jsonRespond(409, ['success' => false, 'message' => 'An account with this email already exists.']);
    }

    // usernames are required and limited to 50 chars by the provided schema;
    // derive a unique, short value from the email local-part.
    $localPart = strstr($email, '@', true) ?: 'user';
    $usernameBase = preg_replace('/[^a-zA-Z0-9._-]/', '', $localPart) ?: 'user';
    $usernameBase = substr($usernameBase, 0, 40);

    $pdo->beginTransaction();
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $username = $usernameBase . '_' . bin2hex(random_bytes(4));

    $insert = $pdo->prepare(
        'INSERT INTO users
            (username, email, password, role, first_name, last_name, account_status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$username, $email, $passwordHash, $role, $firstName, $lastName, 'Active']);
    $userId = (int) $pdo->lastInsertId();

    if ($role === 'Teacher') {
        $teacher = $pdo->prepare(
            'INSERT INTO teachers (user_id, first_name, last_name, verified)
             VALUES (?, ?, ?, 0)'
        );
        $teacher->execute([$userId, $firstName, $lastName]);
    }

    $pdo->commit();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    jsonRespond(201, ['success' => true, 'message' => 'Account created successfully. You can now sign in.']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ((int) $e->getCode() === 23000) {
        jsonRespond(409, ['success' => false, 'message' => 'An account with this email already exists.']);
    }
    error_log('Registration request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to create the account right now. Check the server database configuration.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Registration request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to create the account right now.']);
}
