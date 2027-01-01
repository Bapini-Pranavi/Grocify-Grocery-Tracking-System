<?php
require_once __DIR__ . '/env.php';

// Keep mysqli error handling consistent across PHP 8.x versions
mysqli_report(MYSQLI_REPORT_OFF);

$host   = (string) grocify_env('DB_HOST', 'localhost');
$port   = (int) grocify_env('DB_PORT', 3306);
$user   = (string) grocify_env('DB_USER', 'root');
$pass   = (string) grocify_env('DB_PASS', '');
$dbname = (string) grocify_env('DB_NAME', 'grocify');
$useSsl = grocify_bool('DB_SSL', false);
$sslCa  = (string) grocify_env('DB_SSL_CA', '');

$conn = mysqli_init();
if (!$conn) {
    error_log('Database initialization failed.');
    http_response_code(500);
    die('Service temporarily unavailable.');
}

$flags = 0;

if ($useSsl) {
    $caPath = null;
    if ($sslCa !== '' && file_exists($sslCa)) {
        $caPath = $sslCa;
    } else {
        // Common system CA bundle paths (Debian php:8.2-apache, Alpine, RHEL)
        $candidates = [
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ];
        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                $caPath = $candidate;
                break;
            }
        }
    }

    $conn->ssl_set(null, null, $caPath, null, null);
    $flags = MYSQLI_CLIENT_SSL;
}

$connected = $conn->real_connect($host, $user, $pass, $dbname, $port, null, $flags);

if (!$connected || $conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    if (grocify_bool('APP_DEBUG', false)) {
        die('Database connection failed: ' . htmlspecialchars($conn->connect_error));
    }
    die('Database connection failed. Please try again later.');
}

$conn->set_charset('utf8mb4');
