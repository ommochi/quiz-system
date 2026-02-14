<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

// ============================================
// AUTHENTICATION FUNCTIONS
// ============================================

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['admin_id']);
}

// Check if admin
function isAdmin() {
    return isset($_SESSION['admin_id']);
}

// Redirect
function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url");
        exit();
    } else {
        echo "<script>window.location.href='$url';</script>";
        exit();
    }
}

// ============================================
// SECURITY FUNCTIONS
// ============================================

// Sanitize input
function sanitize($input) {
    global $conn;
    if (is_array($input)) {
        foreach ($input as $key => $value) {
            $input[$key] = sanitize($value);
        }
        return $input;
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

// Validate CSRF token
function validateCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && 
           hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// Get user IP
function getUserIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// ============================================
// VALIDATION FUNCTIONS
// ============================================

// Password strength checker
function checkPasswordStrength($password) {
    $strength = 0;
    if (strlen($password) >= 8) $strength++;
    if (preg_match('/[a-z]/', $password)) $strength++;
    if (preg_match('/[A-Z]/', $password)) $strength++;
    if (preg_match('/[0-9]/', $password)) $strength++;
    if (preg_match('/[^a-zA-Z0-9]/', $password)) $strength++;
    return $strength;
}

// Check if email exists
function emailExists($email) {
    global $conn;
    $sql = "SELECT id FROM users WHERE email = ? 
            UNION 
            SELECT id FROM admin WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// ============================================
// CALCULATION FUNCTIONS
// ============================================

// Calculate percentage
function calculatePercentage($correct, $total) {
    if ($total == 0) return 0;
    return round(($correct / $total) * 100, 2);
}

// Format date
function formatDate($date, $format = 'M d, Y h:i A') {
    return date($format, strtotime($date));
}

// Time ago function
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return $diff . ' seconds ago';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 2592000) {
        return floor($diff / 86400) . ' days ago';
    } else {
        return date('M d, Y', $time);
    }
}

// ============================================
// DATABASE GET FUNCTIONS
// ============================================

// Get user by ID
function getUserById($id) {
    global $conn;
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Get subject by ID
function getSubjectById($id) {
    global $conn;
    $sql = "SELECT * FROM subjects WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Get user statistics
function getUserStats($user_id) {
    global $conn;
    $sql = "SELECT 
            COUNT(DISTINCT id) as total_quizzes,
            COALESCE(AVG(percentage), 0) as avg_score,
            COALESCE(MAX(percentage), 0) as best_score,
            COUNT(DISTINCT subject_id) as subjects_taken
            FROM results 
            WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// ============================================
// ✅ ADMIN DASHBOARD STATISTICS - IMPORTANT
// ============================================

function getQuizStatistics() { 
    global $conn; 
    $stats = []; 
    
    try {
        // Total users
        $result = $conn->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
        
        // Total questions
        $result = $conn->query("SELECT COUNT(*) as total FROM quiz_questions");
        $stats['total_questions'] = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
        
        // Total quizzes taken
        $result = $conn->query("SELECT COUNT(*) as total FROM results");
        $stats['total_quizzes'] = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
        
        // Average score
        $result = $conn->query("SELECT AVG(percentage) as avg FROM results");
        $stats['average_score'] = 0;
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $stats['average_score'] = round($row['avg'] ?? 0, 1);
        }
        
        // Total subjects
        $result = $conn->query("SELECT COUNT(*) as total FROM subjects");
        $stats['total_subjects'] = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
        
        // Today's quizzes
        $today = date('Y-m-d');
        $result = $conn->query("SELECT COUNT(*) as total FROM results WHERE DATE(quiz_date) = '$today'");
        $stats['today_quizzes'] = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['total'] : 0;
        
    } catch (Exception $e) {
        // Error handling - koi bhi error aaye to default values return karo
        $stats['total_users'] = 0;
        $stats['total_questions'] = 0;
        $stats['total_quizzes'] = 0;
        $stats['average_score'] = 0;
        $stats['total_subjects'] = 0;
        $stats['today_quizzes'] = 0;
    }
    
    return $stats; 
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

// Generate random string
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

// Log activity
function logActivity($user_id, $action, $details = '') {
    global $conn;
    $ip = getUserIP();
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $user_id, $action, $details, $ip, $user_agent);
    return $stmt->execute();
}

?>