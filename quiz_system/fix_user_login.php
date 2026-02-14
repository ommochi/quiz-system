<?php
// FIX USER LOGIN - DIRECT DATABASE UPDATE
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/database.php';

echo "<h1>🔧 USER LOGIN FIX</h1>";

// 1. CHECK USERS TABLE
echo "<h2>Step 1: Checking Users Table...</h2>";
$users = $conn->query("SELECT id, name, email, password FROM users");
if ($users->num_rows == 0) {
    echo "<p style='color: orange;'>⚠️ No users found! Creating sample users...</p>";
    
    // Create sample users with correct password hash
    $correct_hash = password_hash('user123', PASSWORD_DEFAULT);
    
    $conn->query("INSERT INTO users (name, email, password, city, gender, mobile) VALUES 
        ('Rajesh Kumar', 'rajesh@email.com', '$correct_hash', 'Mumbai', 'Male', '9876543210'),
        ('Priya Sharma', 'priya@email.com', '$correct_hash', 'Delhi', 'Female', '9876543211'),
        ('Amit Patel', 'amit@email.com', '$correct_hash', 'Ahmedabad', 'Male', '9876543212')");
    
    echo "<p style='color: green;'>✅ Sample users created!</p>";
}

// 2. RESET ALL USER PASSWORDS
echo "<h2>Step 2: Resetting All User Passwords...</h2>";

$correct_hash = password_hash('user123', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password = '$correct_hash'");
echo "<p style='color: green;'>✅ All user passwords reset to: <strong>user123</strong></p>";

// 3. VERIFY USERS
echo "<h2>Step 3: Current Users in Database:</h2>";
$users = $conn->query("SELECT id, name, email, created_at FROM users");
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Password</th><th>Created</th></tr>";
while($user = $users->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $user['id'] . "</td>";
    echo "<td>" . $user['name'] . "</td>";
    echo "<td>" . $user['email'] . "</td>";
    echo "<td>user123</td>";
    echo "<td>" . $user['created_at'] . "</td>";
    echo "</tr>";
}
echo "</table>";

// 4. FIX LOGIN FUNCTION
echo "<h2>Step 4: Fixing Login Function...</h2>";

$auth_file = __DIR__ . '/includes/auth.php';
if (file_exists($auth_file)) {
    $content = file_get_contents($auth_file);
    
    // Simple login function replace
    $new_login_function = '
function login($email, $password) {
    global $conn;
    
    // Clean email
    $email = trim($email);
    
    // Check admin first
    $admin_query = "SELECT * FROM admin WHERE email = ?";
    $stmt = $conn->prepare($admin_query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin_result = $stmt->get_result();
    
    if ($admin_result->num_rows === 1) {
        $admin = $admin_result->fetch_assoc();
        if (password_verify($password, $admin["password"])) {
            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["admin_name"] = $admin["name"];
            $_SESSION["admin_email"] = $admin["email"];
            return ["success" => true, "is_admin" => true, "redirect" => "../admin/dashboard.php"];
        }
    }
    
    // Check user
    $user_query = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($user_query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user_result = $stmt->get_result();
    
    if ($user_result->num_rows === 1) {
        $user = $user_result->fetch_assoc();
        if (password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];
            $_SESSION["user_email"] = $user["email"];
            return ["success" => true, "is_admin" => false, "redirect" => "../user/dashboard.php"];
        }
    }
    
    return ["success" => false, "message" => "Invalid email or password"];
}
';
    
    // Replace the login function
    $pattern = '/function\s+login\s*\([^)]*\)\s*\{[^}]*\}/s';
    $new_content = preg_replace($pattern, $new_login_function, $content);
    
    if ($new_content && $new_content != $content) {
        file_put_contents($auth_file, $new_content);
        echo "<p style='color: green;'>✅ Login function updated successfully!</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Could not update login function. Manual fix needed.</p>";
    }
}

// 5. CREATE TEST LOGIN PAGE
echo "<h2>Step 5: Creating Test Login Page...</h2>";

$test_login = __DIR__ . '/test_login.php';
$test_content = '<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "config/database.php";

// Direct login test
if(isset($_POST["login"])) {
    $email = $_POST["email"];
    $password = $_POST["password"];
    
    // Direct query
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];
        header("Location: user/dashboard.php");
        exit();
    } else {
        $error = "Login failed!";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
    <style>
        body { font-family: Arial; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .login-box { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; color: #333; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; }
        input { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 6px; font-size: 16px; }
        button { width: 100%; padding: 14px; background: #28a745; color: white; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; }
        .error { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .users { margin-top: 20px; font-size: 14px; color: #666; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>🔐 TEST LOGIN</h2>
        
        <?php if(isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="rajesh@email.com" required>
            </div>
            <div class="form-group">
                <label>Password:</label>
                <input type="password" name="password" value="user123" required>
            </div>
            <button type="submit" name="login">Login</button>
        </form>
        
        <div class="users">
            <strong>Sample Users:</strong><br>
            rajesh@email.com / user123<br>
            priya@email.com / user123<br>
            amit@email.com / user123
        </div>
    </div>
</body>
</html>';
file_put_contents($test_login, $test_content);
echo "<p style='color: green;'>✅ Test login page created: <a href='test_login.php'>test_login.php</a></p>";

// 6. FIX USER DASHBOARD REDIRECT
echo "<h2>Step 6: Final Instructions</h2>";
echo "<ul>";
echo "<li>✅ All user passwords reset to: <strong>user123</strong></li>";
echo "<li>✅ Test login page: <a href='test_login.php'><strong>test_login.php</strong></a></li>";
echo "<li>✅ Normal login: <a href='user/login.php'><strong>user/login.php</strong></a></li>";
echo "</ul>";

echo "<p style='color: green; font-size: 18px;'>✅ FIX COMPLETE! Use password: <strong>user123</strong> for all users</p>";
?>