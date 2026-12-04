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

$token = strtolower(trim((string) ($_POST['token'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$confirmation = (string) ($_POST['password_confirmation'] ?? '');
$passwordLength = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);

if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    jsonRespond(400, ['success' => false, 'message' => 'This reset link is invalid or has expired. Request a new one.']);
}
if ($passwordLength < 8 || $passwordLength > 4096) {
    jsonRespond(400, ['success' => false, 'message' => 'Password must be at least 8 characters.']);
}
if (!hash_equals($password, $confirmation)) {
    jsonRespond(400, ['success' => false, 'message' => 'The passwords do not match.']);
}

try {
    require_once __DIR__ . '/password-reset-common.php';
    require __DIR__ . '/db.php';
    ensurePasswordResetTable($pdo);

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT user_id FROM password_reset_tokens
         WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()
         LIMIT 1 FOR UPDATE'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();

    if (!$reset) {
        $pdo->rollBack();
        jsonRespond(400, ['success' => false, 'message' => 'This reset link is invalid or has expired. Request a new one.']);
    }

    $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $reset['user_id']]);
    if ($update->rowCount() !== 1) {
        $pdo->rollBack();
        jsonRespond(400, ['success' => false, 'message' => 'This reset link is invalid or has expired. Request a new one.']);
    }

    $delete = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
    $delete->execute([(int) $reset['user_id']]);
    $pdo->commit();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    jsonRespond(200, ['success' => true, 'message' => 'Your password has been updated. You can now sign in.']);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Password update failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to update your password right now. Please try again later.']);
}
