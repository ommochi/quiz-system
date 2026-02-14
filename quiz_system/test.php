<?php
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
</html>