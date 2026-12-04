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

require_once __DIR__ . '/admin-guard.php';

try {
    $pdo = requireAdmin();
    $action = trim((string) ($_POST['action'] ?? ''));
    $targetId = filter_var($_POST['target_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($targetId === false) {
        jsonRespond(400, ['success' => false, 'message' => 'Choose a valid record.']);
    }

    if ($action === 'user_status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['Active', 'Suspended'], true)) {
            jsonRespond(400, ['success' => false, 'message' => 'Choose a valid account status.']);
        }
        if ((int) $targetId === (int) $_SESSION['user_id']) {
            jsonRespond(400, ['success' => false, 'message' => 'You cannot change your own account status.']);
        }
        $stmt = $pdo->prepare("UPDATE users SET account_status = ? WHERE id = ? AND role IN ('Student', 'Teacher')");
        $stmt->execute([$status, (int) $targetId]);
    } elseif ($action === 'review_status') {
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
            jsonRespond(400, ['success' => false, 'message' => 'Choose a valid review status.']);
        }
        $stmt = $pdo->prepare('UPDATE teacher_reviews SET status = ? WHERE id = ?');
        $stmt->execute([$status, (int) $targetId]);
    } elseif ($action === 'teacher_update') {
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $verified = (string) ($_POST['verified'] ?? '');
        $validName = static fn (string $name): bool => $name !== '' &&
            (function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name)) <= 100 &&
            (bool) preg_match('/^[\p{L}][\p{L}\p{M} .\x27-]*$/u', $name);
        if (!$validName($firstName) || !$validName($lastName) || !in_array($verified, ['0', '1'], true)) {
            jsonRespond(400, ['success' => false, 'message' => 'Enter valid teacher names and verification status.']);
        }

        $pdo->beginTransaction();
        $teacher = $pdo->prepare('SELECT user_id FROM teachers WHERE user_id = ? LIMIT 1');
        $teacher->execute([(int) $targetId]);
        if (!$teacher->fetch()) {
            $pdo->rollBack();
            jsonRespond(404, ['success' => false, 'message' => 'Teacher record not found.']);
        }
        $updateUser = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ? WHERE id = ? AND role = 'Teacher'");
        $updateUser->execute([$firstName, $lastName, (int) $targetId]);
        if ($updateUser->rowCount() === 0) {
            $exists = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Teacher' LIMIT 1");
            $exists->execute([(int) $targetId]);
            if (!$exists->fetch()) {
                $pdo->rollBack();
                jsonRespond(404, ['success' => false, 'message' => 'Teacher account not found.']);
            }
        }
        $updateTeacher = $pdo->prepare('UPDATE teachers SET first_name = ?, last_name = ?, verified = ? WHERE user_id = ?');
        $updateTeacher->execute([$firstName, $lastName, (int) $verified, (int) $targetId]);
        $pdo->commit();
    } else {
        jsonRespond(400, ['success' => false, 'message' => 'Unknown administrator action.']);
    }

    header('Location: ../pages/admin.php?notice=' . rawurlencode('Changes saved.'));
    exit;
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Administrator action failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to save the change. Please try again.');
}
