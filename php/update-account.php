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
if (($_SESSION['logged_in'] ?? false) !== true || (int) ($_SESSION['user_id'] ?? 0) < 1) {
    jsonRespond(403, ['success' => false, 'message' => 'Sign in to update your account.']);
}
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token'])) {
    jsonRespond(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}

$firstName = trim((string) ($_POST['first_name'] ?? ''));
$lastName = trim((string) ($_POST['last_name'] ?? ''));
$username = trim((string) ($_POST['username'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$currentPassword = (string) ($_POST['current_password'] ?? '');
$newPassword = (string) ($_POST['new_password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$length = static fn (string $value): int => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
$validName = static fn (string $value): bool => $value !== '' && $length($value) <= 100 &&
    (bool) preg_match('/^[\p{L}][\p{L}\p{M} .\x27-]*$/u', $value);

if (!$validName($firstName) || !$validName($lastName)) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter valid first and last names (100 characters maximum).']);
}
if ($username === '' || $length($username) > 50 || !preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
    jsonRespond(400, ['success' => false, 'message' => 'Username must be 1–50 characters and use only letters, numbers, dots, underscores or hyphens.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 255) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}
if ($currentPassword === '') {
    jsonRespond(400, ['success' => false, 'message' => 'Enter your current password to confirm these changes.']);
}
if ($newPassword !== '' && $length($newPassword) < 8) {
    jsonRespond(400, ['success' => false, 'message' => 'New password must be at least 8 characters.']);
}
if ($newPassword !== $confirmPassword) {
    jsonRespond(400, ['success' => false, 'message' => 'New password and confirmation do not match.']);
}

try {
    require __DIR__ . '/db.php';
    $userId = (int) $_SESSION['user_id'];
    $pdo->beginTransaction();

    $lookup = $pdo->prepare(
        'SELECT id, username, email, password, role, account_status
         FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
    );
    $lookup->execute([$userId]);
    $user = $lookup->fetch();
    $storedHash = is_array($user) && is_string($user['password'] ?? null) ? $user['password'] : '';
    $hashInfo = $storedHash !== '' ? password_get_info($storedHash) : ['algo' => null];
    if (!$user || $user['account_status'] !== 'Active' || !isset($hashInfo['algo']) ||
        $hashInfo['algo'] === null || !password_verify($currentPassword, $storedHash)) {
        $pdo->rollBack();
        jsonRespond(403, ['success' => false, 'message' => 'Current password is incorrect or this account is inactive.']);
    }

    $duplicate = $pdo->prepare('SELECT id FROM users WHERE (email = ? OR username = ?) AND id <> ? LIMIT 1');
    $duplicate->execute([$email, $username, $userId]);
    if ($duplicate->fetch()) {
        $pdo->rollBack();
        jsonRespond(409, ['success' => false, 'message' => 'That email address or username is already in use.']);
    }

    $passwordHash = $newPassword !== '' ? password_hash($newPassword, PASSWORD_DEFAULT) : $storedHash;
    if (!is_string($passwordHash) || $passwordHash === '') {
        throw new RuntimeException('Could not hash new password.');
    }
    $update = $pdo->prepare(
        'UPDATE users SET username = ?, email = ?, first_name = ?, last_name = ?, password = ? WHERE id = ?'
    );
    $update->execute([$username, $email, $firstName, $lastName, $passwordHash, $userId]);

    if ($user['role'] === 'Teacher') {
        $teacher = $pdo->prepare('UPDATE teachers SET first_name = ?, last_name = ? WHERE user_id = ?');
        $teacher->execute([$firstName, $lastName, $userId]);
    }

    $pdo->commit();
    $_SESSION['first_name'] = $firstName;
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    jsonRespond(200, ['success' => true, 'message' => 'Your account details have been updated.', 'redirect' => '../pages/profile.php?updated=1']);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ((string) $e->getCode() === '23000') {
        jsonRespond(409, ['success' => false, 'message' => 'That email address or username is already in use.']);
    }
    error_log('Account update failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to update your account right now. Please try again.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Account update failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to update your account right now. Please try again.']);
}
