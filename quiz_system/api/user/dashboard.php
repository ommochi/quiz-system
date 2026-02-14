<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();

$user_id = $_SESSION['user_id'];

// Get user statistics
$stats_sql = "SELECT 
                COUNT(*) as total_quizzes,
                COALESCE(AVG(percentage), 0) as avg_score,
                COALESCE(MAX(percentage), 0) as best_score,
                COUNT(DISTINCT subject_id) as subjects_taken,
                SUM(correct_answers) as total_correct,
                SUM(wrong_answers) as total_wrong
              FROM results 
              WHERE user_id = ?";
$stats_stmt = $conn->prepare($stats_sql);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats = $stats_stmt->get_result()->fetch_assoc();

// Get recent quizzes
$recent_sql = "SELECT r.*, s.name as subject_name 
               FROM results r 
               JOIN subjects s ON r.subject_id = s.id 
               WHERE r.user_id = ? 
               ORDER BY r.quiz_date DESC 
               LIMIT 5";
$recent_stmt = $conn->prepare($recent_sql);
$recent_stmt->bind_param("i", $user_id);
$recent_stmt->execute();
$recent_quizzes = $recent_stmt->get_result();

// Get subject-wise performance
$subject_sql = "SELECT s.id, s.name, 
                       COUNT(r.id) as attempts,
                       COALESCE(AVG(r.percentage), 0) as avg_score,
                       COALESCE(MAX(r.percentage), 0) as best_score
                FROM subjects s
                LEFT JOIN results r ON s.id = r.subject_id AND r.user_id = ?
                WHERE s.is_active = 1
                GROUP BY s.id, s.name
                ORDER BY s.name";
$subject_stmt = $conn->prepare($subject_sql);
$subject_stmt->bind_param("i", $user_id);
$subject_stmt->execute();
$subject_performance = $subject_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OMMI's QUIZ</title>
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
            margin: 30px auto;
            padding: 0 20px;
        }
        
        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .welcome-text h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .welcome-text p {
            opacity: 0.9;
        }
        
        .welcome-btn {
            background: white;
            color: #667eea;
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .welcome-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }
        
        .stat-icon.blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .stat-icon.green { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .stat-icon.orange { background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); }
        .stat-icon.red { background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); }
        
        .stat-info h3 {
            font-size: 2rem;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-info p {
            color: #666;
        }
        
        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        
        /* Cards */
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .card-header h3 {
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .view-all {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }
        
        /* Recent Quizzes List */
        .quiz-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .quiz-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: background 0.3s;
        }
        
        .quiz-item:hover {
            background: #e9ecef;
        }
        
        .quiz-info h4 {
            color: #333;
            margin-bottom: 5px;
        }
        
        .quiz-info p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .quiz-score {
            text-align: right;
        }
        
        .score-percentage {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .score-percentage.high { color: #28a745; }
        .score-percentage.medium { color: #ffc107; }
        .score-percentage.low { color: #dc3545; }
        
        .score-detail {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Subject Performance */
        .subject-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .subject-item:last-child {
            border-bottom: none;
        }
        
        .subject-name {
            font-weight: 500;
            color: #333;
        }
        
        .subject-stats {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .subject-score {
            font-weight: 600;
            color: #667eea;
        }
        
        .subject-attempts {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 15px;
        }
        
        .empty-state p {
            margin-bottom: 20px;
        }
        
        .btn-outline {
            display: inline-block;
            padding: 10px 20px;
            border: 2px solid #667eea;
            color: #667eea;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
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
            
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .welcome-section {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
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
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="subject_selection.php" class="nav-link">
                <i class="fas fa-question-circle"></i> Take Quiz
            </a>
            <a href="profile.php" class="nav-link">
                <i class="fas fa-user"></i> Profile
            </a>
            <a href="logout.php" class="nav-link logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>

<div class="container">
    <!-- Welcome Section -->
    <div class="welcome-section">
        <div class="welcome-text">
            <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! 👋</h1>
            <p>Ready to test your knowledge? Take a quiz and improve your score.</p>
        </div>
        <a href="subject_selection.php" class="welcome-btn">
            <i class="fas fa-play-circle"></i> Start New Quiz
        </a>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['total_quizzes'] ?? 0; ?></h3>
                <p>Total Quizzes</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo round($stats['avg_score'] ?? 0, 1); ?>%</h3>
                <p>Average Score</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo round($stats['best_score'] ?? 0, 1); ?>%</h3>
                <p>Best Score</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo ($stats['total_correct'] ?? 0) + ($stats['total_wrong'] ?? 0); ?></h3>
                <p>Total Questions</p>
            </div>
        </div>
    </div>
    
    <!-- Main Content Grid -->
    <div class="dashboard-grid">
        <!-- Recent Quizzes -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-history" style="color: #667eea;"></i> Recent Quizzes</h3>
                <a href="#" class="view-all">View All →</a>
            </div>
            
            <?php if ($recent_quizzes->num_rows > 0): ?>
            <div class="quiz-list">
                <?php while($quiz = $recent_quizzes->fetch_assoc()): 
                    $score_class = 'low';
                    if ($quiz['percentage'] >= 70) $score_class = 'high';
                    elseif ($quiz['percentage'] >= 40) $score_class = 'medium';
                ?>
                <div class="quiz-item">
                    <div class="quiz-info">
                        <h4><?php echo htmlspecialchars($quiz['subject_name']); ?></h4>
                        <p><i class="far fa-clock"></i> <?php echo date('M d, Y', strtotime($quiz['quiz_date'])); ?></p>
                    </div>
                    <div class="quiz-score">
                        <div class="score-percentage <?php echo $score_class; ?>">
                            <?php echo round($quiz['percentage']); ?>%
                        </div>
                        <div class="score-detail">
                            <?php echo $quiz['correct_answers']; ?>/<?php echo $quiz['total_questions']; ?> correct
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-clipboard-list"></i>
                <p>You haven't taken any quizzes yet.</p>
                <a href="subject_selection.php" class="btn-outline">Take Your First Quiz</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Subject Performance -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie" style="color: #667eea;"></i> Subject Performance</h3>
            </div>
            
            <?php if ($subject_performance->num_rows > 0): ?>
            <div class="subject-list">
                <?php while($subject = $subject_performance->fetch_assoc()): ?>
                <div class="subject-item">
                    <span class="subject-name"><?php echo htmlspecialchars($subject['name']); ?></span>
                    <div class="subject-stats">
                        <span class="subject-score"><?php echo round($subject['avg_score'], 1); ?>%</span>
                        <span class="subject-attempts"><?php echo $subject['attempts']; ?> attempts</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-chart-line"></i>
                <p>No performance data available.</p>
            </div>
            <?php endif; ?>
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
</html>