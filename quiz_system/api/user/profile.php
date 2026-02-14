<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get user details
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $city = sanitize($_POST['city']);
    $gender = sanitize($_POST['gender']);
    $mobile = sanitize($_POST['mobile']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Update basic info
    $update_sql = "UPDATE users SET name = ?, city = ?, gender = ?, mobile = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ssssi", $name, $city, $gender, $mobile, $user_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['user_name'] = $name;
        $success = "Profile updated successfully!";
        
        // Update password if provided
        if (!empty($current_password) && !empty($new_password)) {
            if (password_verify($current_password, $user['password'])) {
                if ($new_password === $confirm_password) {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $pass_sql = "UPDATE users SET password = ? WHERE id = ?";
                    $pass_stmt = $conn->prepare($pass_sql);
                    $pass_stmt->bind_param("si", $password_hash, $user_id);
                    if ($pass_stmt->execute()) {
                        $success = "Profile and password updated successfully!";
                    }
                } else {
                    $error = "New passwords do not match!";
                }
            } else {
                $error = "Current password is incorrect!";
            }
        }
    } else {
        $error = "Error updating profile!";
    }
    
    // Refresh user data
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// Get user statistics
$stats_sql = "SELECT 
                COUNT(*) as total_quizzes,
                AVG(percentage) as avg_score,
                MAX(percentage) as best_score,
                SUM(correct_answers) as total_correct,
                SUM(wrong_answers) as total_wrong
              FROM results 
              WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent activity
$activity_sql = "SELECT r.*, s.name as subject_name 
                 FROM results r 
                 JOIN subjects s ON r.subject_id = s.id 
                 WHERE r.user_id = ? 
                 ORDER BY r.quiz_date DESC 
                 LIMIT 5";
$activity_stmt = $conn->prepare($activity_sql);
$activity_stmt->bind_param("i", $user_id);
$activity_stmt->execute();
$recent_activity = $activity_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - OMMI's QUIZ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        
        /* Navigation Bar */
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-brand {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-brand i {
            font-size: 1.8rem;
        }
        
        .nav-menu {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .nav-link {
            color: #333;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 0;
            position: relative;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: #667eea;
        }
        
        .nav-link.active {
            color: #667eea;
        }
        
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #667eea;
            border-radius: 3px 3px 0 0;
        }
        
        .nav-link.logout {
            background: #dc3545;
            color: white;
            padding: 8px 20px;
            border-radius: 5px;
        }
        
        .nav-link.logout:hover {
            background: #c82333;
            color: white;
        }
        
        .nav-link.logout.active::after {
            display: none;
        }
        
        .menu-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #333;
        }
        
        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        /* Profile Header */
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            border: 4px solid white;
        }
        
        .profile-info h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .profile-info p {
            opacity: 0.9;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .profile-info i {
            margin-right: 5px;
        }
        
        /* Alerts */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* Profile Grid */
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .card-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .card-header h3 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card-header h3 i {
            color: #667eea;
        }
        
        /* Form */
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            border-color: #667eea;
            outline: none;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        
        input[readonly] {
            background: #f8f9fa;
            cursor: not-allowed;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
            width: 100%;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Activity List */
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .activity-info h4 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .activity-info p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .activity-score {
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .activity-score.high { color: #28a745; }
        .activity-score.medium { color: #ffc107; }
        .activity-score.low { color: #dc3545; }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .btn-outline {
            display: inline-block;
            padding: 12px 25px;
            border: 2px solid #667eea;
            color: #667eea;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            text-align: center;
            flex: 1;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: #667eea;
            color: white;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
            
            .nav-menu {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: 0 5px 10px rgba(0,0,0,0.1);
                gap: 15px;
            }
            
            .nav-menu.active {
                display: flex;
            }
            
            .nav-link {
                width: 100%;
                text-align: center;
            }
            
            .nav-link.active::after {
                display: none;
            }
            
            .profile-grid {
                grid-template-columns: 1fr;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<!-- Navigation Bar -->
<nav class="navbar">
    <div class="nav-container">
        <a href="dashboard.php" class="nav-brand">
            <i class="fas fa-brain"></i> OMMI's QUIZ
        </a>
        
        <div class="menu-toggle" onclick="toggleMenu()">
            <i class="fas fa-bars"></i>
        </div>
        
        <div class="nav-menu" id="navMenu">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="subject_selection.php" class="nav-link">
                <i class="fas fa-question-circle"></i> Take Quiz
            </a>
            <a href="profile.php" class="nav-link active">
                <i class="fas fa-user"></i> Profile
            </a>
            <a href="logout.php" class="nav-link logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="profile-avatar">
            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
        </div>
        <div class="profile-info">
            <h1><?php echo htmlspecialchars($user['name']); ?></h1>
            <p>
                <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></span>
                <span><i class="fas fa-calendar"></i> Member since <?php echo date('M Y', strtotime($user['created_at'])); ?></span>
            </p>
        </div>
    </div>
    
    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <!-- Profile Grid -->
    <div class="profile-grid">
        <!-- Left Column - Edit Profile -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user-edit"></i> Edit Profile</h3>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label>City</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="Male" <?php echo ($user['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($user['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($user['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Mobile Number</label>
                        <input type="tel" name="mobile" value="<?php echo htmlspecialchars($user['mobile'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Profile
                    </button>
                </form>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-lock"></i> Change Password</h3>
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password">
                    </div>
                    
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password">
                    </div>
                    
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key"></i> Change Password
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Right Column - Statistics & Activity -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar"></i> Your Statistics</h3>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_quizzes'] ?? 0; ?></div>
                        <div class="stat-label">Quizzes Taken</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo round($stats['avg_score'] ?? 0, 1); ?>%</div>
                        <div class="stat-label">Average Score</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_correct'] ?? 0; ?></div>
                        <div class="stat-label">Correct Answers</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_wrong'] ?? 0; ?></div>
                        <div class="stat-label">Wrong Answers</div>
                    </div>
                </div>
                
                <div class="stat-card" style="margin-bottom: 0;">
                    <div class="stat-number" style="color: #ffc107;"><?php echo round($stats['best_score'] ?? 0, 1); ?>%</div>
                    <div class="stat-label">Best Score</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Activity</h3>
                </div>
                
                <?php if ($recent_activity->num_rows > 0): ?>
                <div class="activity-list">
                    <?php while($activity = $recent_activity->fetch_assoc()): 
                        $score_class = 'low';
                        if ($activity['percentage'] >= 70) $score_class = 'high';
                        elseif ($activity['percentage'] >= 40) $score_class = 'medium';
                    ?>
                    <div class="activity-item">
                        <div class="activity-info">
                            <h4><?php echo htmlspecialchars($activity['subject_name']); ?></h4>
                            <p><i class="far fa-clock"></i> <?php echo date('M d, Y', strtotime($activity['quiz_date'])); ?></p>
                        </div>
                        <div class="activity-score <?php echo $score_class; ?>">
                            <?php echo round($activity['percentage']); ?>%
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p style="color: #666; text-align: center; padding: 20px;">No recent activity</p>
                <?php endif; ?>
            </div>
            
            <div class="action-buttons">
                <a href="dashboard.php" class="btn-outline">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="subject_selection.php" class="btn-outline">
                    <i class="fas fa-play-circle"></i> Take Quiz
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function toggleMenu() {
    document.getElementById('navMenu').classList.toggle('active');
}

// Close menu when clicking outside
document.addEventListener('click', function(event) {
    const menu = document.getElementById('navMenu');
    const toggle = document.querySelector('.menu-toggle');
    
    if (!menu.contains(event.target) && !toggle.contains(event.target) && menu.classList.contains('active')) {
        menu.classList.remove('active');
    }
});
</script>

</body>
</html>s