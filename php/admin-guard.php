<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

/** Return the database connection only for a currently active Admin account. */
function requireAdmin(): PDO
{
    if (($_SESSION['logged_in'] ?? false) !== true ||
        ($_SESSION['role'] ?? '') !== 'Admin' ||
        (int) ($_SESSION['user_id'] ?? 0) < 1) {
        http_response_code(403);
        exit('Administrator access is required.');
    }

    require __DIR__ . '/db.php';
    $check = $pdo->prepare(
        "SELECT id FROM users WHERE id = ? AND role = 'Admin' AND account_status = 'Active' LIMIT 1"
    );
    $check->execute([(int) $_SESSION['user_id']]);
    if (!$check->fetch()) {
        $_SESSION = [];
        http_response_code(403);
        exit('Administrator access is required.');
    }

    return $pdo;
}
