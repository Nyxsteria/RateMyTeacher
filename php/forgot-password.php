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
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    jsonRespond(400, ['success' => false, 'message' => 'Enter a valid email address.']);
}

try {
    require_once __DIR__ . '/password-reset-common.php';
    require __DIR__ . '/db.php';
    ensurePasswordResetTable($pdo);

    $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always return the same response for known and unknown addresses.
    $genericResponse = [
        'success' => true,
        'message' => 'If an account matches that email, a password-reset link will be sent shortly.',
    ];
    if (!$user) {
        jsonRespond(200, $genericResponse);
    }

    $baseUrl = passwordResetBaseUrl();
    $mailFrom = trim((string) getenv('MAIL_FROM'));
    if ($baseUrl === null || !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) {
        error_log('Password reset email is not configured; set APP_BASE_URL and MAIL_FROM.');
        jsonRespond(200, $genericResponse);
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);

    $pdo->beginTransaction();
    $delete = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
    $delete->execute([(int) $user['id']]);
    $insert = $pdo->prepare(
        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)'
    );
    $insert->execute([(int) $user['id'], $tokenHash, $expiresAt]);
    $pdo->commit();

    $resetUrl = $baseUrl . '/pages/forgotten-password.html?token=' . rawurlencode($token);
    $subject = 'Rate My Teacher password reset';
    $body = "We received a request to reset the password for your Rate My Teacher account.\n\n"
        . "Use this link within one hour to choose a new password:\n{$resetUrl}\n\n"
        . "If you did not request this, you can ignore this email. Your password will not change.\n";
    $sent = mail($email, $subject, $body, [
        'From' => $mailFrom,
        'Content-Type' => 'text/plain; charset=UTF-8',
        'X-Mailer' => 'Rate My Teacher',
    ]);

    if (!$sent) {
        $remove = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? AND token_hash = ?');
        $remove->execute([(int) $user['id'], $tokenHash]);
        error_log('Password reset email could not be sent. Check the server mail transport.');
    }

    jsonRespond(200, $genericResponse);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Password reset request failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to process the request right now. Please try again later.']);
}
