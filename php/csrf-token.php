<?php

declare(strict_types=1);

require_once __DIR__ . '/session.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    jsonRespond(405, ['success' => false, 'message' => 'Invalid request.']);
}

header('Cache-Control: no-store, private');
jsonRespond(200, ['success' => true, 'csrf_token' => $_SESSION['csrf_token']]);
