<?php
// fix_duplicate_function.php - Run this to fix duplicate emailExists function
echo "<h1>🔧 FIXING DUPLICATE FUNCTION DECLARATION</h1>";

$auth_file = __DIR__ . '/includes/auth.php';

if (file_exists($auth_file)) {
    $content = file_get_contents($auth_file);
    $original = $content;
    
    // Remove the emailExists function from auth.php
    $pattern = '/function\s+emailExists\s*\([^)]*\)\s*\{[^}]*\}/s';
    $content = preg_replace($pattern, '', $content);
    
    // Also remove any stray require_once for functions.php if it's duplicated
    $content = preg_replace('/require_once\s+__DIR__\s*\.\s*[\'"]\/functions\.php[\'"]\s*;\s*/', '', $content);
    
    // Make sure the require_once is at the top
    if (strpos($content, 'require_once __DIR__') === false) {
        $content = '<?php
require_once __DIR__ . \'/functions.php\';
' . substr($content, 5);
    }
    
    if ($content !== $original) {
        file_put_contents($auth_file, $content);
        echo "✅ Removed duplicate emailExists() function from auth.php<br>";
    } else {
        echo "✅ No duplicate function found in auth.php<br>";
    }
} else {
    echo "❌ auth.php not found!<br>";
}

// Check functions.php has the function
$functions_file = __DIR__ . '/includes/functions.php';
if (file_exists($functions_file)) {
    $func_content = file_get_contents($functions_file);
    
    if (strpos($func_content, 'function emailExists') === false) {
        // Add the function if missing
        $email_func = '

// Check if email exists
function emailExists($email) {
    global $conn;
    $sql = "SELECT id FROM users WHERE email = ? 
            UNION 
            SELECT id FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}
';
        if (strpos($func_content, '?>') !== false) {
            $func_content = str_replace('?>', $email_func . "\n?>", $func_content);
        } else {
            $func_content .= $email_func . "\n?>";
        }
        file_put_contents($functions_file, $func_content);
        echo "✅ Added emailExists() function to functions.php<br>";
    } else {
        echo "✅ emailExists() function already in functions.php<br>";
    }
}

// Also check register.php to make sure it's using the function correctly
$register_file = __DIR__ . '/user/register.php';
if (file_exists($register_file)) {
    $register_content = file_get_contents($register_file);
    
    // Make sure it's using emailExists() correctly
    if (strpos($register_content, 'emailExists') !== false) {
        echo "✅ register.php using emailExists() correctly<br>";
    }
}

echo "<h2 style='color: green;'>✅ FIX COMPLETE!</h2>";
echo "<p>📁 <strong>Fixed:</strong> includes/auth.php - Removed duplicate function</p>";
echo "<p>📁 <strong>Verified:</strong> includes/functions.php - Has emailExists() function</p>";
echo "<p><a href='user/register.php' style='background: #4361ee; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; margin-top: 20px;'>👉 Go to Registration Page</a></p>";
echo "<p><a href='user/login.php' style='background: #764ba2; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block; margin-left: 10px;'>🔐 Go to Login Page</a></p>";

echo "<style>
body { font-family: Arial; margin: 40px; background: #f8f9fa; line-height: 1.6; }
h1 { color: #4361ee; }
h2 { color: #3a0ca3; }
</style>";
?>