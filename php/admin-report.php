<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once __DIR__ . '/admin-guard.php';
$pdo = requireAdmin();

$from = trim((string) ($_GET['from'] ?? date('Y-m-d', strtotime('-30 days'))));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$isDate = static fn (string $value): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) &&
    date('Y-m-d', strtotime($value)) === $value;
if (!$isDate($from) || !$isDate($to) || $from > $to) {
    http_response_code(400);
    exit('Choose a valid date range.');
}

try {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.created_at, r.status, r.rating, r.comment,
                t.first_name AS teacher_first_name, t.last_name AS teacher_last_name,
                s.first_name AS student_first_name, s.last_name AS student_last_name
         FROM teacher_reviews AS r
         JOIN users AS t ON t.id = r.teacher_user_id
         JOIN users AS s ON s.id = r.student_user_id
         WHERE r.created_at >= ? AND r.created_at < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $stmt->execute([$from . ' 00:00:00', $to . ' 00:00:00']);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ratemyteacher-report-' . $from . '-to-' . $to . '.csv"');
    header('Cache-Control: no-store, private');
    $output = fopen('php://output', 'w');
    if ($output === false) {
        throw new RuntimeException('Could not open report output.');
    }
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Review ID', 'Submitted at', 'Status', 'Rating', 'Teacher', 'Student', 'Comment']);
    while ($row = $stmt->fetch()) {
        $safeCsv = static function (string $value): string {
            return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'" . $value : $value;
        };
        fputcsv($output, [
            (int) $row['id'],
            (string) $row['created_at'],
            $safeCsv((string) $row['status']),
            (int) $row['rating'],
            $safeCsv(trim((string) $row['teacher_first_name'] . ' ' . (string) $row['teacher_last_name'])),
            $safeCsv(trim((string) $row['student_first_name'] . ' ' . (string) $row['student_last_name'])),
            $safeCsv((string) $row['comment']),
        ]);
    }
    fclose($output);
} catch (Throwable $e) {
    error_log('Administrator report failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to generate the report. Please try again.');
}
