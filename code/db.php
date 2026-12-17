<?php
/**
 * Shared PDO database connection for the Book Library application.
 * Uses prepared statements natively and throws exceptions on SQL errors.
 */

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'book_library';
$dbUser = 'root';
$dbPass = '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Use native server-side prepared statements instead of client emulation.
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    // Avoid exposing database credentials or stack traces to end users.
    http_response_code(500);
    exit('Unable to connect to the Book Library database. Please check MySQL configuration.');
}
