<?php
// FIX SESSION_START() ERRORS
echo "<h1>🔧 FIXING SESSION_START() ERRORS</h1>";

$root = __DIR__;
$files_to_fix = [];
$directories = ['', 'user', 'admin', 'includes', 'config'];

foreach ($directories as $dir) {
    $path = $dir ? "$root/$dir" : $root;
    if (is_dir($path)) {
        $files = glob("$path/*.php");
        $files_to_fix = array_merge($files_to_fix, $files);
    }
}

$count = 0;
foreach ($files_to_fix as $file) {
    $content = file_get_contents($file);
    $original = $content;
    
    // Replace session_start() with safe version
    $content = preg_replace('/session_start\s*\(\s*\)\s*;/', 'if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }', $content);
    
    // Remove duplicate session_start() calls
    $content = preg_replace('/if \(session_status\(\) \=\=\= PHP_SESSION_NONE\) \{ session_start\(\); \}[\r\n\s]+if \(session_status\(\) \=\=\= PHP_SESSION_NONE\) \{ session_start\(\); \}/', 'if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }', $content);
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "<p style='color: green;'>✅ Fixed: " . basename($file) . "</p>";
        $count++;
    }
}

// Fix database.php specifically
$db_file = "$root/config/database.php";
if (file_exists($db_file)) {
    $db_content = '<?php
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
}
ob_start();

define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "quiz_system");
define("DB_CHARSET", "utf8mb4");

define("SITE_NAME", "OMMI\'s QUIZ");

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset(DB_CHARSET);
date_default_timezone_set("Asia/Kolkata");

require_once __DIR__ . "/constants.php";
?>';
    file_put_contents($db_file, $db_content);
    echo "<p style='color: green;'>✅ Fixed: database.php</p>";
}

echo "<h2 style='color: green;'>✅ FIXED $count FILES!</h2>";
echo "<p>Session errors should be gone now.</p>";
echo "<p><a href='index.php' style='background: #667eea; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>👉 GO TO HOMEPAGE</a></p>";
?>