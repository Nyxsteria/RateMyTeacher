<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/session.php';
header('Cache-Control: no-store, private');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    jsonRespond(405, ['success' => false, 'message' => 'Invalid request.']);
}

if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token'])) {
    jsonRespond(403, ['success' => false, 'message' => 'Invalid or missing security token.']);
}

$firstName = trim((string) ($_POST['first_name'] ?? ''));
$lastName = trim((string) ($_POST['last_name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$role = trim((string) ($_POST['role'] ?? 'Student'));

if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
    jsonRespond(400, ['success' => false, 'message' => 'All fields are required.']);
}

if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
    jsonRespond(400, ['success' => false, 'message' => 'Names must be 100 characters or fewer.']);
}

if (!preg_match('/^[A-Za-Z][A-Za-Z .\'-]*$/u', $firstName) ||
    !preg_match('/^[A-Za-Z][A-Za-Z .\'-]*$/u', $lastName)) {
    jsonRespond(400, ['success' => false, 'message' => 'Names contain invalid characters.']);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}

if (!in_array($role, ['Student', 'Teacher'], true)) {
    jsonRespond(400, ['success' => false, 'message' => 'Invalid account type.']);
}

if (mb_strlen($password) < 8) {
    jsonRespond(400, ['success' => false, 'message' => 'Password must be at least 8 characters.']);
}

if (!preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password)) {
    jsonRespond(400, ['success' => false, 'message' => 'Password must include upper and lower case letters and a number.']);
}

try {
    require __DIR__ . '/db.php';

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1');
    $check->execute([$email, $email]);
    if ($check->fetch()) {
        jsonRespond(409, ['success' => false, 'message' => 'An account with this email already exists.']);
    }

    $pdo->beginTransaction();

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        'INSERT INTO users
            (username, email, password, role, first_name, last_name, account_status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $email,
        $email,
        $passwordHash,
        $role,
        $firstName,
        $lastName,
        'Active',
    ]);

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

    jsonRespond(201, [
        'success' => true,
        'message' => 'Account created successfully. You can now sign in.',
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ((int) $e->getCode() === 23000) {
        jsonRespond(409, ['success' => false, 'message' => 'An account with this email already exists.']);
    }

    error_log('Registration request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to create the account right now.']);
} catch (Throwable $e) {
    error_log('Registration request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to create the account right now.']);
}
