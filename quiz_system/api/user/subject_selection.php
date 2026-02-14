<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();

// Get all active subjects
$subjects = $conn->query("SELECT * FROM subjects WHERE is_active = 1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Subject - OMMI's QUIZ</title>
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
        
        /* Page Header */
        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            color: #333;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: #666;
            font-size: 1.1rem;
        }
        
        /* Subjects Grid */
        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }
        
        .subject-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .subject-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .subject-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .subject-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        
        .subject-header h3 {
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .subject-meta {
            display: flex;
            justify-content: center;
            gap: 20px;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .subject-body {
            padding: 25px;
        }
        
        .subject-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
            min-height: 80px;
        }
        
        .subject-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-top: 1px solid #f0f0f0;
            border-bottom: 1px solid #f0f0f0;
            margin-bottom: 20px;
        }
        
        .stat {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
            display: block;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .btn-start {
            display: block;
            width: 100%;
            padding: 15px;
            background: #667eea;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .btn-start:hover {
            background: #5a67d8;
        }
        
        /* Empty State */
        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #666;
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
            
            .page-header h1 {
                font-size: 2rem;
            }
            
            .subjects-grid {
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
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="subject_selection.php" class="nav-link active">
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
    <div class="page-header">
        <h1>Choose Your Quiz Subject</h1>
        <p>Select a subject to test your knowledge</p>
    </div>
    
    <?php if ($subjects->num_rows > 0): ?>
    <div class="subjects-grid">
        <?php while($subject = $subjects->fetch_assoc()): 
            // Get question count
            $count_sql = "SELECT COUNT(*) as total FROM quiz_questions WHERE subject_id = ?";
            $count_stmt = $conn->prepare($count_sql);
            $count_stmt->bind_param("i", $subject['id']);
            $count_stmt->execute();
            $count_result = $count_stmt->get_result();
            $question_count = $count_result->fetch_assoc()['total'];
            
            // Get user attempts
            $attempt_sql = "SELECT COUNT(*) as total FROM results WHERE subject_id = ? AND user_id = ?";
            $attempt_stmt = $conn->prepare($attempt_sql);
            $attempt_stmt->bind_param("ii", $subject['id'], $_SESSION['user_id']);
            $attempt_stmt->execute();
            $attempt_result = $attempt_stmt->get_result();
            $attempts = $attempt_result->fetch_assoc()['total'];
        ?>
        <a href="take_quiz.php?subject_id=<?php echo $subject['id']; ?>" class="subject-card">
            <div class="subject-header">
                <div class="subject-icon">
                    <i class="fas <?php echo $subject['id'] == 1 ? 'fa-lightbulb' : 'fa-landmark'; ?>"></i>
                </div>
                <h3><?php echo htmlspecialchars($subject['name']); ?></h3>
                <div class="subject-meta">
                    <span><i class="fas fa-question-circle"></i> <?php echo $question_count; ?> Questions</span>
                </div>
            </div>
            <div class="subject-body">
                <p class="subject-description"><?php echo htmlspecialchars($subject['description']); ?></p>
                
                <div class="subject-stats">
                    <div class="stat">
                        <span class="stat-value"><?php echo $attempts; ?></span>
                        <span class="stat-label">Your Attempts</span>
                    </div>
                    <div class="stat">
                        <span class="stat-value"><?php echo $question_count; ?></span>
                        <span class="stat-label">Total Qs</span>
                    </div>
                </div>
                
                <span class="btn-start">
                    <i class="fas fa-play-circle"></i> Start Quiz
                </span>
            </div>
        </a>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-book-open"></i>
        <h3>No Subjects Available</h3>
        <p>Check back later for new quiz subjects.</p>
    </div>
    <?php endif; ?>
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