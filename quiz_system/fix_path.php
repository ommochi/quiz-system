<?php
// fix_path.php - Run this ONCE to fix all paths
echo "<h1>🔧 FIXING ALL PATHS FOR QUIZ SYSTEM</h1>";

$root_path = __DIR__;
echo "<p>✅ Root path detected: <strong>$root_path</strong></p>";
echo "<p>✅ Base URL: <strong>http://localhost/quiz_system/</strong></p>";

// 1. FIX CONFIG/DATABASE.PHP
$config_file = $root_path . '/config/database.php';
$config_content = '<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
ob_start();

define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "quiz_system");
define("SITE_NAME", "Quiz Master Pro");
define("SITE_URL", "http://localhost/quiz_system/");

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>';
file_put_contents($config_file, $config_content);
echo "✅ Fixed: config/database.php<br>";

// 2. FIX CONFIG/CONSTANTS.PHP
$constants_file = $root_path . '/config/constants.php';
$constants_content = '<?php
define("ROOT_PATH", __DIR__ . "/..");
define("SITE_URL", "http://localhost/quiz_system/");
define("SITE_NAME", "Quiz Master Pro");
define("MAX_QUESTIONS_PER_QUIZ", 10);
define("QUIZ_TIME_LIMIT", 1800);
define("PASSING_PERCENTAGE", 40);
define("ITEMS_PER_PAGE", 10);
define("CSRF_TOKEN_NAME", "csrf_token");
?>';
file_put_contents($constants_file, $constants_content);
echo "✅ Fixed: config/constants.php<br>";

// 3. FIX INCLUDES/FUNCTIONS.PHP
$functions_file = $root_path . '/includes/functions.php';
$functions_content = '<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../config/constants.php";

function isLoggedIn() {
    return isset($_SESSION["user_id"]) || isset($_SESSION["admin_id"]);
}

function isAdmin() {
    return isset($_SESSION["admin_id"]);
}

function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        echo "<script>window.location.href=\'$url\';</script>";
        exit();
    }
}

function sanitize($input) {
    global $conn;
    return htmlspecialchars(trim($input), ENT_QUOTES, "UTF-8");
}

function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function validateCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && 
           hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function calculatePercentage($correct, $total) {
    if ($total == 0) return 0;
    return round(($correct / $total) * 100, 2);
}

function formatDate($date, $format = "M d, Y h:i A") {
    return date($format, strtotime($date));
}
?>';
file_put_contents($functions_file, $functions_content);
echo "✅ Fixed: includes/functions.php<br>";

// 4. FIX INCLUDES/AUTH.PHP
$auth_file = $root_path . '/includes/auth.php';
$auth_content = '<?php
require_once __DIR__ . "/functions.php";

function emailExists($email) {
    global $conn;
    $sql = "SELECT id FROM users WHERE email = ? UNION SELECT id FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function registerUser($data) {
    global $conn;
    $name = sanitize($data["name"]);
    $email = sanitize($data["email"]);
    $password = password_hash($data["password"], PASSWORD_DEFAULT);
    $city = sanitize($data["city"] ?? "");
    $gender = sanitize($data["gender"] ?? "Other");
    $mobile = sanitize($data["mobile"] ?? "");
    
    $sql = "INSERT INTO users (name, email, password, city, gender, mobile) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $name, $email, $password, $city, $gender, $mobile);
    
    if ($stmt->execute()) {
        return ["success" => true, "user_id" => $stmt->insert_id];
    }
    return ["success" => false, "message" => "Registration failed"];
}

function login($email, $password) {
    global $conn;
    $email = sanitize($email);
    
    // Check admin
    $sql = "SELECT * FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    
    if ($admin && password_verify($password, $admin["password"])) {
        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_name"] = $admin["name"];
        return ["success" => true, "is_admin" => true, "redirect" => "../admin/dashboard.php"];
    }
    
    // Check user
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];
        return ["success" => true, "is_admin" => false, "redirect" => "../user/dashboard.php"];
    }
    
    return ["success" => false, "message" => "Invalid email or password"];
}

function logout() {
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    session_regenerate_id(true);
    return true;
}

function requireAuth($admin_only = false) {
    if (!isLoggedIn()) {
        redirect("../user/login.php");
    }
    if ($admin_only && !isAdmin()) {
        redirect("../user/dashboard.php");
    }
}

function requireNoAuth() {
    if (isLoggedIn()) {
        if (isAdmin()) {
            redirect("../admin/dashboard.php");
        } else {
            redirect("../user/dashboard.php");
        }
    }
}
?>';
file_put_contents($auth_file, $auth_content);
echo "✅ Fixed: includes/auth.php<br>";

// 5. FIX USER/LOGIN.PHP
$login_file = $root_path . '/user/login.php';
if (file_exists($login_file)) {
    $login_content = file_get_contents($login_file);
    $login_content = str_replace(
        ["require_once '../config/database.php';", "require_once '../includes/functions.php';", "require_once '../includes/auth.php';"],
        ["require_once __DIR__ . '/../config/database.php';", "require_once __DIR__ . '/../includes/functions.php';", "require_once __DIR__ . '/../includes/auth.php';"],
        $login_content
    );
    file_put_contents($login_file, $login_content);
    echo "✅ Fixed: user/login.php<br>";
}

// 6. FIX ADMIN/DASHBOARD.PHP
$admin_dashboard = $root_path . '/admin/dashboard.php';
if (file_exists($admin_dashboard)) {
    $admin_content = file_get_contents($admin_dashboard);
    $admin_content = str_replace(
        ["require_once '../config/database.php';", "require_once '../includes/functions.php';", "require_once '../includes/auth.php';"],
        ["require_once __DIR__ . '/../config/database.php';", "require_once __DIR__ . '/../includes/functions.php';", "require_once __DIR__ . '/../includes/auth.php';"],
        $admin_content
    );
    file_put_contents($admin_dashboard, $admin_content);
    echo "✅ Fixed: admin/dashboard.php<br>";
}

// 7. CREATE HTACCESS FOR URL REWRITING
$htaccess = $root_path . '/.htaccess';
$htaccess_content = 'RewriteEngine On
RewriteBase /quiz_system/

# Redirect to correct URLs
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
';
file_put_contents($htaccess, $htaccess_content);
echo "✅ Created: .htaccess<br>";

// 8. CREATE TEST CONNECTION FILE
$test_file = $root_path . '/test.php';
$test_content = '<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/includes/auth.php";
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quiz System - Test</title>
    <style>
        body { font-family: Arial; margin: 50px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        h1 { color: #4361ee; }
        .success { color: green; background: #e8f5e9; padding: 15px; border-radius: 8px; }
        .btn { display: inline-block; padding: 12px 25px; background: #4361ee; color: white; text-decoration: none; border-radius: 8px; margin: 10px; }
        .btn:hover { background: #3046c0; }
    </style>
</head>
<body>
    <div class="container">
        <h1>✅ QUIZ SYSTEM - INSTALLATION SUCCESSFUL!</h1>
        <div class="success">
            <p>✔ Database Connected: <?php echo DB_NAME; ?></p>
            <p>✔ Functions Loaded</p>
            <p>✔ Auth System Ready</p>
        </div>
        
        <h2>🔗 ACCESS YOUR SYSTEM:</h2>
        <p>
            <a href="user/login.php" class="btn">🔐 User Login</a>
            <a href="user/register.php" class="btn">📝 Register</a>
            <a href="admin/dashboard.php" class="btn">👑 Admin Panel</a>
        </p>
        
        <h3>📋 DEFAULT ADMIN CREDENTIALS:</h3>
        <p><strong>Email:</strong> admin@quiz.com<br>
        <strong>Password:</strong> Admin@123</p>
        
        <h3>📁 YOUR PROJECT PATH:</h3>
        <p><code><?php echo __DIR__; ?></code></p>
        
        <h3>🌐 YOUR BASE URL:</h3>
        <p><code>http://localhost/quiz_system/</code></p>
    </div>
</body>
</html>';
file_put_contents($test_file, $test_content);
echo "✅ Created: test.php<br>";

echo "<h2 style='color: green; margin-top: 30px;'>🎉 ALL FIXED! READY TO USE!</h2>";
echo "<p><a href='test.php' style='background: #4361ee; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-size: 18px;' target='_blank'>👉 CLICK HERE TO TEST YOUR SYSTEM</a></p>";
echo "<p><a href='user/login.php' style='background: #764ba2; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; font-size: 18px; margin-left: 10px;' target='_blank'>🔐 GO TO LOGIN PAGE</a></p>";
?>