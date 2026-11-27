<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/*
 * Author: Issa Batoul 2271098
 */

// Database configuration
$host = getenv('DB_HOST') ?: 'localhost';
$dbname = 'team08';
$username = 'team08';
$password = getenv('DB_PASSWORD') ?: 'team08';

// Docker development environment
if (file_exists('/.dockerenv')) {
    $host = 'db';
    $password = 'local_team08_password';
}

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed.");
}
