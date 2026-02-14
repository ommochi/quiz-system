<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'config/database.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Direct SQL query
    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header("Location: user/dashboard.php");
            exit();
        } else {
            $message = "❌ Password wrong!";
        }
    } else {
        // Check admin
        $sql = "SELECT * FROM admin WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($admin = $result->fetch_assoc()) {
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $message = "❌ Admin password wrong!";
            }
        } else {
            $message = "❌ Email not found!";
        }
    }
}

// Get all users for display
$users = $conn->query("SELECT id, name, email FROM users");
$admins = $conn->query("SELECT id, name, email FROM admin");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Simple Login</title>
    <style>
        body { font-family: Arial; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; }
        .container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); width: 400px; }
        h2 { text-align: center; color: #333; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 500; }
        input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 16px; }
        input:focus { border-color: #667eea; outline: none; }
        button { width: 100%; padding: 14px; background: #667eea; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; }
        button:hover { background: #5a67d8; }
        .message { padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .error { background: #fee; color: #c33; border: 1px solid #fcc; }
        .success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .user-list { margin-top: 30px; padding-top: 20px; border-top: 2px solid #e0e0e0; }
        .user-list h3 { color: #333; margin-bottom: 15px; }
        .user-item { padding: 8px; background: #f8f9fa; margin-bottom: 5px; border-radius: 4px; font-size: 14px; }
        .admin-badge { background: #ffd700; color: #333; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>🔐 SIMPLE LOGIN</h2>
        
        <?php if ($message): ?>
        <div class="message error"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="Enter email" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit">Login</button>
        </form>
        
        <div class="user-list">
            <h3>📋 Available Users:</h3>
            <?php while($user = $users->fetch_assoc()): ?>
            <div class="user-item">
                <strong><?php echo $user['name']; ?></strong> - <?php echo $user['email']; ?> 
                <span style="color: #28a745;">(password: user123)</span>
            </div>
            <?php endwhile; ?>
            
            <h3 style="margin-top: 15px;">👑 Admins:</h3>
            <?php while($admin = $admins->fetch_assoc()): ?>
            <div class="user-item">
                <strong><?php echo $admin['name']; ?></strong> - <?php echo $admin['email']; ?>
                <span class="admin-badge">ADMIN</span>
                <span style="color: #28a745;">(password: Admin@123)</span>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>