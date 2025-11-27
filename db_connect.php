<?php
// db_connect.php
// This file establishes the PDO connection object ($pdo) for all other scripts.

$host = 'localhost';
$db   = 'bulkbuy24_db'; // Your database name based on screenshots
$user = 'root';        // Default XAMPP/MAMP user
$pass = '';            // Default XAMPP/MAMP password (often empty)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    // Throw exceptions on errors (recommended for development)
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // Fetch results as associative arrays by default
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Turn off emulation mode for better performance and security
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // If connection fails, log the error and stop execution
     error_log("Database Connection Failed: " . $e->getMessage());
     exit("Database connection failed. Check db_connect.php settings.");
}
// $pdo is now defined and ready to use in any file that requires db_connect.php
?>