<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth(true);

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'] ?? 0;
$total_questions = $conn->query("SELECT COUNT(*) as count FROM quiz_questions")->fetch_assoc()['count'] ?? 0;
$total_quizzes = $conn->query("SELECT COUNT(*) as count FROM results")->fetch_assoc()['count'] ?? 0;
$avg_score = $conn->query("SELECT AVG(percentage) as avg FROM results")->fetch_assoc()['avg'] ?? 0;

// Get recent users
$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Get recent results
$recent_results = $conn->query("
    SELECT r.*, u.name as user_name, s.name as subject_name 
    FROM results r 
    JOIN users u ON r.user_id = u.id 
    JOIN subjects s ON r.subject_id = s.id 
    ORDER BY r.quiz_date DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - OMMI's QUIZ</title>
    <!-- FIXED: Correct CSS paths -->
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
        
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 30px 25px;
            border-bottom: 1px solid #4a5568;
        }
        
        .sidebar-header h2 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header h2 i {
            color: #667eea;
        }
        
        .sidebar-header p {
            color: #cbd5e0;
            font-size: 0.9rem;
            margin-top: 10px;
        }
        
        .sidebar-nav {
            padding: 25px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px 25px;
            color: #cbd5e0;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover, .nav-item.active {
            background: #4a5568;
            color: white;
            border-left-color: #667eea;
        }
        
        .nav-item i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }
        
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .page-title h1 {
            font-size: 1.8rem;
            color: #2d3748;
        }
        
        .page-title p {
            color: #718096;
            margin-top: 5px;
        }
        
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .admin-name {
            text-align: right;
        }
        
        .admin-name strong {
            display: block;
            color: #2d3748;
        }
        
        .admin-name span {
            color: #718096;
            font-size: 0.9rem;
        }
        
        .admin-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }
        
        .stat-icon.users { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.questions { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-icon.quizzes { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-icon.score { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        
        .stat-info h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
            color: #2d3748;
        }
        
        .stat-info p {
            color: #718096;
            font-size: 0.95rem;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #edf2f7;
        }
        
        .card-header h3 {
            color: #2d3748;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all {
            color: #667eea;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .user-list, .result-list {
            list-style: none;
        }
        
        .user-item, .result-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #edf2f7;
        }
        
        .user-item:last-child, .result-item:last-child {
            border-bottom: none;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: #edf2f7;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #4a5568;
            font-weight: bold;
        }
        
        .user-info, .result-info {
            flex: 1;
        }
        
        .user-info h4, .result-info h4 {
            color: #2d3748;
            margin-bottom: 3px;
            font-size: 1rem;
        }
        
        .user-info p, .result-info p {
            color: #718096;
            font-size: 0.85rem;
        }
        
        .user-date, .result-score {
            color: #718096;
            font-size: 0.85rem;
        }
        
        .result-score strong {
            color: #667eea;
            font-size: 1.1rem;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 10px;
        }
        
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f7fafc;
            border-radius: 12px;
            text-decoration: none;
            color: #2d3748;
            transition: all 0.3s;
            gap: 10px;
        }
        
        .quick-action-btn:hover {
            background: #667eea;
            color: white;
            transform: translateY(-3px);
        }
        
        .quick-action-btn i {
            font-size: 1.5rem;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                text-align: center;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-brain"></i> OMMI's QUIZ</h2>
                <p>Admin Panel v1.0</p>
                <p style="color: #cbd5e0; margin-top: 15px;">
                    <i class="fas fa-user-shield"></i> 
                    <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>
                </p>
            </div>
            
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage_quiz.php" class="nav-item">
                    <i class="fas fa-question-circle"></i>
                    <span>Manage Questions</span>
                </a>
                <a href="add_question.php" class="nav-item">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Question</span>
                </a>
                <a href="manage_users.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Manage Users</span>
                </a>
                <a href="reports.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Reports</span>
                </a>
                <a href="logout.php" class="nav-item" style="margin-top: 50px; color: #fc8181;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div class="page-title">
                    <h1>Dashboard</h1>
                    <p>Welcome back, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>!</p>
                </div>
                
                <div class="admin-profile">
                    <div class="admin-name">
                        <strong><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></strong>
                        <span>Administrator</span>
                    </div>
                    <div class="admin-avatar">
                        <?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon users">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon questions">
                        <i class="fas fa-question-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_questions; ?></h3>
                        <p>Total Questions</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon quizzes">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_quizzes; ?></h3>
                        <p>Quizzes Taken</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon score">
                        <i class="fas fa-trophy"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo round($avg_score, 1); ?>%</h3>
                        <p>Average Score</p>
                    </div>
                </div>
            </div>
            
            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Recent Users -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-plus"></i> Recent Users</h3>
                        <a href="manage_users.php" class="view-all">View All</a>
                    </div>
                    <div class="user-list">
                        <?php if ($recent_users && $recent_users->num_rows > 0): ?>
                            <?php while($user = $recent_users->fetch_assoc()): ?>
                            <div class="user-item">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <div class="user-info">
                                    <h4><?php echo htmlspecialchars($user['name'] ?? 'Unknown'); ?></h4>
                                    <p><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                                </div>
                                <div class="user-date">
                                    <?php echo isset($user['created_at']) ? date('M d', strtotime($user['created_at'])) : ''; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color: #718096; text-align: center; padding: 20px;">No users found</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Results -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-trophy"></i> Recent Results</h3>
                        <a href="reports.php" class="view-all">View All</a>
                    </div>
                    <div class="result-list">
                        <?php if ($recent_results && $recent_results->num_rows > 0): ?>
                            <?php while($result = $recent_results->fetch_assoc()): ?>
                            <div class="result-item">
                                <div class="user-avatar">
                                    <?php echo strtoupper(substr($result['user_name'] ?? 'U', 0, 1)); ?>
                                </div>
                                <div class="result-info">
                                    <h4><?php echo htmlspecialchars($result['user_name'] ?? 'Unknown'); ?></h4>
                                    <p><?php echo htmlspecialchars($result['subject_name'] ?? ''); ?></p>
                                </div>
                                <div class="result-score">
                                    <strong><?php echo isset($result['percentage']) ? round($result['percentage']) : 0; ?>%</strong>
                                    <span><?php echo ($result['correct_answers'] ?? 0) . '/' . ($result['total_questions'] ?? 0); ?></span>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color: #718096; text-align: center; padding: 20px;">No results found</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="add_question.php" class="quick-action-btn">
                            <i class="fas fa-plus-circle"></i>
                            <span>Add Question</span>
                        </a>
                        <a href="manage_quiz.php" class="quick-action-btn">
                            <i class="fas fa-edit"></i>
                            <span>Manage Quiz</span>
                        </a>
                        <a href="manage_users.php" class="quick-action-btn">
                            <i class="fas fa-users-cog"></i>
                            <span>Manage Users</span>
                        </a>
                        <a href="reports.php" class="quick-action-btn">
                            <i class="fas fa-file-alt"></i>
                            <span>Generate Report</span>
                        </a>
                    </div>
                </div>
                
                <!-- System Info -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-info-circle"></i> System Information</h3>
                    </div>
                    <div style="padding: 10px 0;">
                        <p style="margin-bottom: 15px; color: #4a5568;">
                            <strong>PHP Version:</strong> <?php echo phpversion(); ?><br>
                            <strong>Database:</strong> MySQL<br>
                            <strong>Server:</strong> XAMPP<br>
                            <strong>Date:</strong> <?php echo date('F d, Y'); ?>
                        </p>
                        <p style="color: #718096; font-size: 0.95rem;">
                            <i class="fas fa-check-circle" style="color: #48bb78;"></i> 
                            System is running normally
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Highlight active nav item
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            navItems.forEach(i => i.classList.remove('active'));
            this.classList.add('active');
        });
    });
    </script>
</body>
</html>