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

if (($_SESSION['logged_in'] ?? false) !== true || ($_SESSION['role'] ?? '') !== 'Student' || empty($_SESSION['user_id'])) {
    jsonRespond(403, ['success' => false, 'message' => 'Only signed-in student accounts can submit reviews.']);
}

if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals((string) $_SESSION['csrf_token'], (string) $_POST['csrf_token'])) {
    jsonRespond(403, ['success' => false, 'message' => 'Your session expired. Refresh the page and try again.']);
}

$teacherId = filter_var($_POST['teacher_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
$comment = trim((string) ($_POST['comment'] ?? ''));
$length = static fn (string $value): int => function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);

if ($teacherId === false || $rating === false || $rating < 1 || $rating > 5) {
    jsonRespond(400, ['success' => false, 'message' => 'Choose a valid teacher and rating.']);
}
if ($length($comment) < 20 || $length($comment) > 3000) {
    jsonRespond(400, ['success' => false, 'message' => 'Your review must be between 20 and 3000 characters.']);
}

try {
    require __DIR__ . '/db.php';

    $studentCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Student' AND account_status = 'Active' LIMIT 1");
    $studentCheck->execute([(int) $_SESSION['user_id']]);
    if (!$studentCheck->fetch()) {
        jsonRespond(403, ['success' => false, 'message' => 'Your student account is not active. Sign in again or contact support.']);
    }

    $teacherCheck = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'Teacher' AND account_status = 'Active' LIMIT 1");
    $teacherCheck->execute([$teacherId]);
    if (!$teacherCheck->fetch()) {
        jsonRespond(400, ['success' => false, 'message' => 'That teacher is not available for review.']);
    }

    $insert = $pdo->prepare(
        "INSERT INTO teacher_reviews (student_user_id, teacher_user_id, rating, comment, status)
         VALUES (?, ?, ?, ?, 'pending')"
    );
    $insert->execute([(int) $_SESSION['user_id'], $teacherId, $rating, $comment]);

    jsonRespond(201, ['success' => true, 'message' => 'Your review was submitted and is pending approval.']);
} catch (Throwable $e) {
    error_log('Review submission failed: ' . $e->getMessage());
    jsonRespond(500, ['success' => false, 'message' => 'Unable to submit your review right now. Please try again.']);
}
