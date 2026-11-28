<?php
// config/db.php

// --- DATABASE CONFIGURATION ---
// For Local Development (XAMPP):
//   Host: 127.0.0.1 or localhost
//   Database: musespark
//   User: root
//   Password: (empty)
//
// For Production Hosting (e.g., InfinityFree):
//   Host: Use the MySQL Hostname from your InfinityFree control panel (e.g. sql102.epizy.com)
//   Database: Use the full MySQL DB Name (e.g. epiz_12345678_musespark)
//   User: Use the MySQL Username (e.g. epiz_12345678)
//   Password: Use your account password / vPanel password
// ------------------------------

$host = '127.0.0.1';
$db   = 'musespark';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Securely log or show error in development
     die("Database connection failed. Please ensure MySQL is running in XAMPP: " . $e->getMessage());
}
?>
