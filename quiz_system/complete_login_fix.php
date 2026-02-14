<?php
// COMPLETE LOGIN FIX - RUN THIS ONCE
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/database.php';

echo "<h1>🔧 COMPLETE LOGIN SYSTEM FIX</h1>";

// 1. RESET ALL PASSWORDS
echo "<h2>Step 1: Resetting All Passwords...</h2>";

// Users password = user123
$user_hash = password_hash('user123', PASSWORD_DEFAULT);
$conn->query("UPDATE users SET password = '$user_hash'");
echo "<p>✅ All users password set to: <strong>user123</strong></p>";

// Admin password = Admin@123
$admin_hash = password_hash('Admin@123', PASSWORD_DEFAULT);
$conn->query("UPDATE admin SET password = '$admin_hash'");
echo "<p>✅ All admins password set to: <strong>Admin@123</strong></p>";

// 2. CREATE TEST USERS IF NOT EXISTS
echo "<h2>Step 2: Creating Test Users...</h2>";

$test_users = [
    ['Rajesh Kumar', 'rajesh@email.com', 'user123', 'Mumbai', 'Male', '9876543210'],
    ['Priya Sharma', 'priya@email.com', 'user123', 'Delhi', 'Female', '9876543211'],
    ['Amit Patel', 'amit@email.com', 'user123', 'Ahmedabad', 'Male', '9876543212']
];

foreach ($test_users as $user) {
    $check = $conn->query("SELECT id FROM users WHERE email = '{$user[1]}'");
    if ($check->num_rows == 0) {
        $hash = password_hash($user[2], PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (name, email, password, city, gender, mobile) 
                     VALUES ('{$user[0]}', '{$user[1]}', '$hash', '{$user[3]}', '{$user[4]}', '{$user[5]}')");
        echo "<p>✅ Created user: {$user[0]} - {$user[1]}</p>";
    } else {
        echo "<p>✅ User exists: {$user[0]} - {$user[1]}</p>";
    }
}

// 3. FIX LOGIN.PHP
echo "<h2>Step 3: Creating Fixed Login Page...</h2>";

$login_content = '<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// If already logged in
if (isset($_SESSION["admin_id"])) {
    header("Location: ../admin/dashboard.php");
    exit();
}
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit();
}

require_once __DIR__ . "/../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    
    // Check admin
    $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    
    if ($admin && password_verify($password, $admin["password"])) {
        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_name"] = $admin["name"];
        header("Location: ../admin/dashboard.php");
        exit();
    }
    
    // Check user
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_name"] = $user["name"];
        header("Location: dashboard.php");
        exit();
    }
    
    $error = "Invalid email or password!";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Quiz System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        input:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        button {
            width: 100%;
            padding: 14px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #5a67d8;
        }
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }
        .info {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            font-size: 14px;
        }
        .info h4 {
            color: #333;
            margin-bottom: 10px;
        }
        .info p {
            color: #666;
            margin-bottom: 5px;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Welcome Back!</h2>
        <p class="subtitle">Login to access your account</p>
        
        <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        
        <div class="register-link">
            Don\'t have an account? <a href="register.php">Sign up here</a>
        </div>
        
        <div class="info">
            <h4>📋 Test Credentials:</h4>
            <p><strong>Admin:</strong> admin@quiz.com / Admin@123</p>
            <p><strong>User:</strong> rajesh@email.com / user123</p>
            <p><strong>User:</strong> priya@email.com / user123</p>
        </div>
    </div>
</body>
</html>';

file_put_contents(__DIR__ . '/user/login.php', $login_content);
echo "<p>✅ Fixed login page created!</p>";

// 4. FINAL INSTRUCTIONS
echo "<h2 style='color: green;'>✅ FIX COMPLETE!</h2>";
echo "<ul>";
echo "<li>🔐 <strong>User Password:</strong> user123</li>";
echo "<li>👑 <strong>Admin Password:</strong> Admin@123</li>";
echo "<li>📧 <strong>Test Users:</strong> rajesh@email.com, priya@email.com, amit@email.com</li>";
echo "</ul>";
echo "<p><a href='user/login.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; display: inline-block;'>👉 GO TO LOGIN PAGE</a></p>";
?>