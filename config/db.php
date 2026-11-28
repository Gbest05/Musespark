<?php
// config/db.php

// --- DATABASE CONFIGURATION ---
// Supports Environment Variables for Render + TiDB Serverless (or any cloud MySQL),
// and falls back automatically to Local XAMPP defaults when env vars are not set.
//
// Cloud / TiDB Serverless Environment Variables:
//   DB_HOST   e.g. gateway01.us-east-1.prod.aws.tidbcloud.com
//   DB_PORT   e.g. 4000 (TiDB Serverless) or 3306 (standard MySQL)
//   DB_NAME   e.g. musespark
//   DB_USER   e.g. <prefix>.root
//   DB_PASS   your TiDB password
//   DB_SSL    true (required for TiDB Serverless)
//   DB_SSL_CA optional path to CA bundle (auto-detected on Linux/Docker if omitted)
// ------------------------------

if (!function_exists('musespark_env')) {
    function musespark_env($key, $default = '') {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return $val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }
}

$host    = musespark_env('DB_HOST', '127.0.0.1');
$port    = musespark_env('DB_PORT', '3306');
$db      = musespark_env('DB_NAME', 'musespark');
$user    = musespark_env('DB_USER', 'root');
$pass    = musespark_env('DB_PASS', '');
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$use_ssl = in_array(strtolower((string)musespark_env('DB_SSL', 'false')), ['1', 'true', 'yes', 'on'], true);
if ($use_ssl) {
    $ca_path = musespark_env('DB_SSL_CA', '');
    if ($ca_path === '') {
        foreach ([
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ] as $candidate) {
            if (file_exists($candidate)) {
                $ca_path = $candidate;
                break;
            }
        }
    }
    if ($ca_path !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca_path;
        if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
    }
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    if ($host === '127.0.0.1' || $host === 'localhost') {
        die("Database connection failed. Please ensure MySQL is running in XAMPP: " . $e->getMessage());
    }
    die("Database connection failed. Please verify your cloud database configuration and SSL settings.");
}
?>
