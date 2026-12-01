<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| ERROR HANDLING
|--------------------------------------------------------------------------
*/

error_reporting(E_ALL);
ini_set('display_errors', '0');

/*
|--------------------------------------------------------------------------
| CACHE CONTROL
|--------------------------------------------------------------------------
*/

header('Cache-Control: no-store, private');

/*
|--------------------------------------------------------------------------
| SESSION
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/session.php';

/*
|--------------------------------------------------------------------------
| RESPONSE HELPER
|--------------------------------------------------------------------------
*/

function respond(int $status, array $body): never
{
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $body,
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/*
|--------------------------------------------------------------------------
| ONLY ALLOW POST
|--------------------------------------------------------------------------
*/

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {

    header('Allow: POST');

    respond(405, [
        'success' => false,
        'message' => 'Invalid request.'
    ]);
}

/*
|--------------------------------------------------------------------------
| FORM DATA
|--------------------------------------------------------------------------
*/

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if (
    !is_string($email) ||
    !is_string($password) ||
    !is_string($role)
) {
    respond(400, [
        'success' => false,
        'message' => 'Invalid login details.'
    ]);
}

$email = strtolower(trim($email));
$role = trim($role);

/*
|--------------------------------------------------------------------------
| VALIDATION
|--------------------------------------------------------------------------
*/

if (
    $email === '' ||
    $password === '' ||
    $role === ''
) {
    respond(400, [
        'success' => false,
        'message' => 'Email address and password are required.'
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    respond(400, [
        'success' => false,
        'message' => 'Enter a valid email address.'
    ]);
}

$allowedRoles = [
    'Student',
    'Teacher'
];

if (!in_array($role, $allowedRoles, true)) {

    respond(400, [
        'success' => false,
        'message' => 'Invalid account type.'
    ]);
}

/*
|--------------------------------------------------------------------------
| CLIENT DATA
|--------------------------------------------------------------------------
*/

$ipAddress = substr(
    (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
    0,
    45
);

$userAgent = substr(
    (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
    0,
    1000
);

$windowSeconds = 15 * 60;
$pairLimit = 5;
$ipLimit = 30;

try {

    require __DIR__ . '/db.php';

    /*
    |--------------------------------------------------------------------------
    | FAILURE COUNTER
    |--------------------------------------------------------------------------
    */

    $failureCount = static function (
        PDO $pdo,
        string $where,
        array $params
    ): array {

        $query = $pdo->prepare(
            "SELECT
                COUNT(*) AS failures,
                MIN(event_timestamp) AS oldest_failure
             FROM authentication_events
             WHERE event_type IN (
                'LOGIN_INCORRECT',
                'LOGIN_FAILED'
             )
             AND event_timestamp >= (
                NOW() - INTERVAL 15 MINUTE
             )
             AND {$where}"
        );

        $query->execute($params);

        $result = $query->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'count' => (int) ($result['failures'] ?? 0),
            'oldest' => $result['oldest_failure'] ?? null
        ];
    };

    $pairFailures = $failureCount(
        $pdo,
        'username_attempted = ? AND ip_address = ?',
        [$email, $ipAddress]
    );

    $ipFailures = $failureCount(
        $pdo,
        'ip_address = ?',
        [$ipAddress]
    );

    /*
    |--------------------------------------------------------------------------
    | THROTTLE
    |--------------------------------------------------------------------------
    */

    $throttle = static function (
        array $failures,
        int $limit,
        int $windowSeconds
    ): int {

        if (
            $failures['count'] < $limit ||
            !$failures['oldest']
        ) {
            return 0;
        }

        $oldest = strtotime(
            (string) $failures['oldest']
        );

        return max(
            1,
            $oldest + $windowSeconds - time()
        );
    };

    $retryAfter = max(
        $throttle(
            $pairFailures,
            $pairLimit,
            $windowSeconds
        ),
        $throttle(
            $ipFailures,
            $ipLimit,
            $windowSeconds
        )
    );

    /*
    |--------------------------------------------------------------------------
    | FIND USER
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare(
        "SELECT
            id,
            username,
            email,
            password,
            role,
            account_status
         FROM users
         WHERE email = ?
         AND role = ?
         AND account_status = 'Active'
         LIMIT 1"
    );

    $stmt->execute([
        $email,
        $role
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    /*
    |--------------------------------------------------------------------------
    | EVENT LOGGER
    |--------------------------------------------------------------------------
    */

    $writeEvent = static function (
        PDO $pdo,
        ?int $userId,
        string $eventType,
        string $loginAttempt,
        string $ipAddress,
        string $userAgent,
        ?string $failureReason = null,
        ?string $sessionIdentifier = null
    ): void {

        $log = $pdo->prepare(
            "INSERT INTO authentication_events (
                user_id,
                event_type,
                username_attempted,
                ip_address,
                user_agent,
                session_identifier,
                failure_reason
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $log->execute([
            $userId,
            $eventType,
            $loginAttempt,
            $ipAddress,
            $userAgent,
            $sessionIdentifier,
            $failureReason
        ]);
    };

    /*
    |--------------------------------------------------------------------------
    | THROTTLED LOGIN
    |--------------------------------------------------------------------------
    */

    if ($retryAfter > 0) {

        $writeEvent(
            $pdo,
            $user ? (int) $user['id'] : null,
            'LOGIN_THROTTLED',
            $email,
            $ipAddress,
            $userAgent,
            'RATE_LIMITED'
        );

        respond(429, [
            'success' => false,
            'message' => 'Too many unsuccessful attempts. Please try again later.'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SUCCESSFUL LOGIN
    |--------------------------------------------------------------------------
    */

    if (
        $user &&
        password_verify(
            $password,
            (string) $user['password']
        )
    ) {

        session_regenerate_id(true);

        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = (string) $user['username'];
        $_SESSION['email'] = (string) $user['email'];
        $_SESSION['role'] = (string) $user['role'];

        $sessionIdentifier = hash(
            'sha256',
            session_id()
        );

        $writeEvent(
            $pdo,
            (int) $user['id'],
            'LOGIN_SUCCESS',
            $email,
            $ipAddress,
            $userAgent,
            null,
            $sessionIdentifier
        );

        header('Location: ../pages/home.php');
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | FAILED LOGIN
    |--------------------------------------------------------------------------
    */

    $writeEvent(
        $pdo,
        $user ? (int) $user['id'] : null,
        $user ? 'LOGIN_INCORRECT' : 'LOGIN_FAILED',
        $email,
        $ipAddress,
        $userAgent,
        $user
            ? 'INVALID_PASSWORD'
            : 'ACCOUNT_NOT_FOUND_OR_ROLE_MISMATCH'
    );

    respond(401, [
        'success' => false,
        'message' => 'Email address, password or account type is incorrect.'
    ]);

} catch (Throwable $e) {

    error_log(
        'Login request failed: ' . $e->getMessage()
    );

    respond(500, [
        'success' => false,
        'message' => 'Unable to sign in right now. Please try again later.'
    ]);
}