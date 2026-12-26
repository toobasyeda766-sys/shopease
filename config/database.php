<?php

$host = 'localhost';
$dbname = 'shopease_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log('ShopEase database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed. Check the ShopEase database configuration.');
}
