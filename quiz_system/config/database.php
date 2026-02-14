<?php
// VERCEL ENVIRONMENT
$db_host = getenv('DB_HOST') ?: 'your-planetscale-host.com';
$db_user = getenv('DB_USER') ?: 'your-username';
$db_pass = getenv('DB_PASS') ?: 'your-password';
$db_name = getenv('DB_NAME') ?: 'your-database';

define('DB_HOST', $db_host);
define('DB_USER', $db_user);
define('DB_PASS', $db_pass);
define('DB_NAME', $db_name);
define('SITE_URL', getenv('APP_URL') ?: 'https://your-app.vercel.app');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>