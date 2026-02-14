<?php
// QUICK FIX - ADMIN DASHBOARD FUNCTION
$functions_file = 'C:\xampp\htdocs\quiz_system\includes\functions.php';
$function_code = '

// Admin dashboard statistics function
function getQuizStatistics() {
    global $conn;
    $stats = [];
    $stats["total_users"] = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()["total"] ?? 0;
    $stats["total_questions"] = $conn->query("SELECT COUNT(*) as total FROM quiz_questions")->fetch_assoc()["total"] ?? 0;
    $stats["total_quizzes"] = $conn->query("SELECT COUNT(*) as total FROM results")->fetch_assoc()["total"] ?? 0;
    $stats["average_score"] = round($conn->query("SELECT AVG(percentage) as avg FROM results")->fetch_assoc()["avg"] ?? 0, 1);
    return $stats;
}
';

file_put_contents($functions_file, $function_code, FILE_APPEND);
echo "✅ Function added to functions.php<br>";
echo "<a href='admin/dashboard.php' style='background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px;'>👉 GO TO ADMIN DASHBOARD</a>";
?>