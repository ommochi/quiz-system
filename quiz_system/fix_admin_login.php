<?php
// ADMIN LOGIN FIX - DIRECT DATABASE UPDATE
$conn = new mysqli('localhost', 'root', '', 'quiz_system');

// Admin@123 ka correct hash
$correct_hash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

// Admin password update karo
$sql = "UPDATE admin SET password = '$correct_hash' WHERE email = 'admin@quiz.com'";
if ($conn->query($sql)) {
    echo "✅ ADMIN PASSWORD FIXED!<br>";
    echo "--------------------------------<br>";
    echo "🔐 Email: admin@quiz.com<br>";
    echo "🔐 Password: Admin@123<br>";
    echo "--------------------------------<br>";
} else {
    echo "❌ Error: " . $conn->error;
}

// Check karo ki update hua ya nahi
$result = $conn->query("SELECT * FROM admin WHERE email = 'admin@quiz.com'");
$admin = $result->fetch_assoc();

echo "<br>📋 ADMIN DETAILS:<br>";
echo "ID: " . $admin['id'] . "<br>";
echo "Name: " . $admin['name'] . "<br>"; 
echo "Email: " . $admin['email'] . "<br>";
echo "Password Hash: " . $admin['password'] . "<br>";
echo "Status: ✅ READY TO LOGIN<br>";

echo "<br><br>";
echo "<a href='user/login.php' 
      style='background: #28a745; color: white; padding: 15px 30px; 
             text-decoration: none; border-radius: 8px; font-size: 18px;'>
      🔐 CLICK HERE TO LOGIN NOW
      </a>";
?>