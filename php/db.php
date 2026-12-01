<?php

declare(strict_types=1);

// Keep these values aligned with the MySQL account configured on the LAMP server.
$host = 'localhost';
$dbname = '367163';
$user = '367163';
$password = 'worth';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    // Keep connection details out of the response; use the PHP error log for diagnosis.
    error_log('Database connection failed: ' . $e->getMessage());
    throw new RuntimeException('Database connection failed.', 0, $e);
}
