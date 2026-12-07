<?php
// config/db.php — PDO MySQL Connection (NFR-04 ACID Support)
$host = '127.0.0.1';
$db   = 'adsms_db';
$user = 'root';
$pass = ''; // Default XAMPP MySQL password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed']);
    } else {
        die('Database connection failed. Please ensure MySQL is running and adsms_db is imported.');
    }
    exit;
}
