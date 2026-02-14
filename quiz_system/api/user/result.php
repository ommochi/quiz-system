<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();

// Clear any previous output buffers
ob_clean();

// Check if results are available in session
if (!isset($_SESSION['quiz_results'])) {
    // Try to get from database if result_id is provided
    if (isset($_GET['id'])) {
        $result_id = intval($_GET['id']);
        $user_id = $_SESSION['user_id'];
        
        // Get main result
        $sql = "SELECT r.*, s.name as subject_name 
                FROM results r 
                JOIN subjects s ON r.subject_id = s.id 
                WHERE r.id = ? AND r.user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $result_id, $user_id);
        $stmt->execute();
        $result_data = $stmt->get_result()->fetch_assoc();
        
        if ($result_data) {
            // Get detailed results with question data - FIXED QUERY
            $detail_sql = "SELECT q.id, q.question, 
                                  q.option1, q.option2, q.option3, q.option4, 
                                  q.correct_answer, q.explanation, q.difficulty,
                                  ur.user_answer, ur.is_correct
                           FROM user_responses ur
                           JOIN quiz_questions q ON ur.question_id = q.id
                           WHERE ur.result_id = ?
                           ORDER BY ur.id";
            $detail_stmt = $conn->prepare($detail_sql);
            $detail_stmt->bind_param("i", $result_id);
            $detail_stmt->execute();
            $detailed_results = $detail_stmt->get_result();
            
            $detailed = [];
            while ($row = $detailed_results->fetch_assoc()) {
                $detailed[] = $row;
            }
            
            // Calculate unanswered
            $unanswered = 0;
            foreach ($detailed as $item) {
                if (!isset($item['user_answer']) || $item['user_answer'] == 0) {
                    $unanswered++;
                }
            }
            
            $_SESSION['quiz_results'] = [
                'result_id' => $result_data['id'],
                'subject_name' => $result_data['subject_name'],
                'subject_id' => $result_data['subject_id'],
                'total' => $result_data['total_questions'],
                'correct' => $result_data['correct_answers'],
                'wrong' => $result_data['wrong_answers'],
                'unanswered' => $unanswered,
                'percentage' => $result_data['percentage'],
                'score' => $result_data['score'],
                'time_taken' => $result_data['time_taken'],
                'quiz_date' => $result_data['quiz_date'],
                'detailed_results' => $detailed
            ];
        }
    }
    
    if (!isset($_SESSION['quiz_results'])) {
        $_SESSION['error'] = 'No quiz results found. Please take a quiz first.';
        header("Location: subject_selection.php");
        exit();
    }
}

$results = $_SESSION['quiz_results'];
$subject_id = $results['subject_id'] ?? 0;
$detailed_results = $results['detailed_results'] ?? [];

// Calculate performance rating
$performance_rating = '';
$rating_color = '';
$rating_icon = '';

if ($results['percentage'] >= 90) {
    $performance_rating = 'Excellent!';
    $rating_color = '#28a745';
    $rating_icon = '🏆';
} elseif ($results['percentage'] >= 75) {
    $performance_rating = 'Very Good';
    $rating_color = '#20c997';
    $rating_icon = '🎯';
} elseif ($results['percentage'] >= 60) {
    $performance_rating = 'Good';
    $rating_color = '#17a2b8';
    $rating_icon = '👍';
} elseif ($results['percentage'] >= 40) {
    $performance_rating = 'Average';
    $rating_color = '#ffc107';
    $rating_icon = '📊';
} else {
    $performance_rating = 'Needs Improvement';
    $rating_color = '#dc3545';
    $rating_icon = '📚';
}

// Calculate stats by difficulty
$easy_correct = 0;
$easy_total = 0;
$medium_correct = 0;
$medium_total = 0;
$hard_correct = 0;
$hard_total = 0;

foreach ($detailed_results as $item) {
    $difficulty = $item['difficulty'] ?? 'medium';
    $is_correct = isset($item['is_correct']) ? $item['is_correct'] : false;
    
    if ($difficulty == 'easy') {
        $easy_total++;
        if ($is_correct) $easy_correct++;
    } elseif ($difficulty == 'medium') {
        $medium_total++;
        if ($is_correct) $medium_correct++;
    } elseif ($difficulty == 'hard') {
        $hard_total++;
        if ($is_correct) $hard_correct++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - OMMI's QUIZ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .results-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .results-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .results-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .results-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .results-header .subject-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 50px;
            margin-top: 15px;
            font-size: 1rem;
        }
        
        .score-summary {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            flex-wrap: wrap;
            gap: 40px;
        }
        
        .score-circle-container {
            text-align: center;
        }
        
        .score-circle {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: conic-gradient(<?php echo $rating_color; ?> <?php echo $results['percentage']; ?>%, #e0e0e0 0deg);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            margin-bottom: 15px;
        }
        
        .score-circle::before {
            content: '';
            position: absolute;
            width: 160px;
            height: 160px;
            background: white;
            border-radius: 50%;
        }
        
        .score-inner {
            position: relative;
            text-align: center;
            z-index: 1;
        }
        
        .score-inner h2 {
            font-size: 3rem;
            color: #333;
            line-height: 1;
        }
        
        .score-inner span {
            color: #666;
            font-size: 0.9rem;
        }
        
        .rating-badge {
            font-size: 1.5rem;
            font-weight: bold;
            color: <?php echo $rating_color; ?>;
            margin-top: 10px;
        }
        
        .score-details {
            flex: 1;
            min-width: 300px;
        }
        
        .score-details h3 {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .stat-card.correct {
            border-top: 4px solid #28a745;
        }
        
        .stat-card.wrong {
            border-top: 4px solid #dc3545;
        }
        
        .stat-card.unanswered {
            border-top: 4px solid #ffc107;
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            display: block;
        }
        
        .stat-value.correct {
            color: #28a745;
        }
        
        .stat-value.wrong {
            color: #dc3545;
        }
        
        .stat-value.unanswered {
            color: #ffc107;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        
        .stat-percent {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
        }
        
        .time-info {
            display: flex;
            align-items: center;
            gap: 15px;
            color: #666;
            font-size: 1rem;
            margin-top: 15px;
        }
        
        .time-info i {
            color: #667eea;
        }
        
        .difficulty-analysis {
            padding: 30px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .difficulty-analysis h3 {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
        }
        
        .difficulty-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        
        .difficulty-card {
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .difficulty-card.easy {
            background: #d4edda;
        }
        
        .difficulty-card.medium {
            background: #fff3cd;
        }
        
        .difficulty-card.hard {
            background: #f8d7da;
        }
        
        .difficulty-title {
            font-size: 1.1rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .difficulty-score {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .difficulty-total {
            font-size: 0.9rem;
            opacity: 0.8;
        }
        
        .detailed-analysis {
            padding: 30px;
        }
        
        .detailed-analysis h3 {
            font-size: 1.3rem;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .question-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .question-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid;
        }
        
        .question-item.correct {
            border-left-color: #28a745;
        }
        
        .question-item.wrong {
            border-left-color: #dc3545;
        }
        
        .question-item.unanswered {
            border-left-color: #ffc107;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .question-number {
            font-weight: bold;
            color: #333;
        }
        
        .question-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-correct {
            background: #d4edda;
            color: #155724;
        }
        
        .status-wrong {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-unanswered {
            background: #fff3cd;
            color: #856404;
        }
        
        .question-text {
            font-size: 1.1rem;
            color: #333;
            margin-bottom: 15px;
            padding: 10px;
            background: white;
            border-radius: 5px;
        }
        
        .options-review {
            display: grid;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .option-review {
            display: flex;
            align-items: center;
            padding: 12px;
            background: white;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            gap: 12px;
        }
        
        .option-review.correct-answer {
            background: #d4edda;
            border-color: #28a745;
        }
        
        .option-review.user-answer {
            background: #cce5ff;
            border-color: #667eea;
        }
        
        .option-review.wrong-answer {
            background: #f8d7da;
            border-color: #dc3545;
        }
        
        .option-letter {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .option-text {
            flex: 1;
            color: #333;
        }
        
        .option-badge {
            font-size: 0.8rem;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(0,0,0,0.05);
        }
        
        .explanation {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #ffc107;
        }
        
        .explanation h5 {
            color: #856404;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
            border-top: 1px solid #e0e0e0;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid #667eea;
            color: #667eea;
        }
        
        .btn-outline:hover {
            background: #667eea;
            color: white;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .score-summary {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .difficulty-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="results-container">
        <div class="results-header">
            <h1>Quiz Results</h1>
            <p><?php echo htmlspecialchars($results['subject_name'] ?? 'Quiz'); ?></p>
            <div class="subject-badge">
                <i class="far fa-calendar"></i> <?php echo date('F j, Y, g:i a', strtotime($results['quiz_date'] ?? 'now')); ?>
            </div>
        </div>
        
        <!-- Score Summary -->
        <div class="score-summary">
            <div class="score-circle-container">
                <div class="score-circle">
                    <div class="score-inner">
                        <h2><?php echo round($results['percentage'] ?? 0); ?>%</h2>
                        <span>Overall Score</span>
                    </div>
                </div>
                <div class="rating-badge">
                    <?php echo $rating_icon; ?> <?php echo $performance_rating; ?>
                </div>
            </div>
            
            <div class="score-details">
                <h3>Performance Summary</h3>
                <div class="stats-grid">
                    <div class="stat-card correct">
                        <span class="stat-value correct"><?php echo $results['correct'] ?? 0; ?></span>
                        <span class="stat-label">Correct</span>
                        <div class="stat-percent">
                            <?php echo ($results['total'] ?? 0) > 0 ? round((($results['correct'] ?? 0) / ($results['total'] ?? 1)) * 100) : 0; ?>%
                        </div>
                    </div>
                    
                    <div class="stat-card wrong">
                        <span class="stat-value wrong"><?php echo $results['wrong'] ?? 0; ?></span>
                        <span class="stat-label">Wrong</span>
                        <div class="stat-percent">
                            <?php echo ($results['total'] ?? 0) > 0 ? round((($results['wrong'] ?? 0) / ($results['total'] ?? 1)) * 100) : 0; ?>%
                        </div>
                    </div>
                    
                    <div class="stat-card unanswered">
                        <span class="stat-value unanswered"><?php echo $results['unanswered'] ?? 0; ?></span>
                        <span class="stat-label">Unanswered</span>
                        <div class="stat-percent">
                            <?php echo ($results['total'] ?? 0) > 0 ? round((($results['unanswered'] ?? 0) / ($results['total'] ?? 1)) * 100) : 0; ?>%
                        </div>
                    </div>
                </div>
                
                <div class="time-info">
                    <i class="fas fa-clock"></i>
                    <span>Time Taken: <?php echo gmdate("i:s", $results['time_taken'] ?? 0); ?></span>
                    <i class="fas fa-question-circle" style="margin-left: auto;"></i>
                    <span>Total Questions: <?php echo $results['total'] ?? 0; ?></span>
                </div>
            </div>
        </div>
        
        <!-- Difficulty Analysis -->
        <?php if ($easy_total > 0 || $medium_total > 0 || $hard_total > 0): ?>
        <div class="difficulty-analysis">
            <h3><i class="fas fa-chart-bar"></i> Performance by Difficulty</h3>
            <div class="difficulty-grid">
                <?php if ($easy_total > 0): ?>
                <div class="difficulty-card easy">
                    <div class="difficulty-title">Easy Questions</div>
                    <div class="difficulty-score"><?php echo $easy_correct; ?>/<?php echo $easy_total; ?></div>
                    <div class="difficulty-total"><?php echo $easy_total > 0 ? round(($easy_correct / $easy_total) * 100) : 0; ?>% correct</div>
                </div>
                <?php endif; ?>
                
                <?php if ($medium_total > 0): ?>
                <div class="difficulty-card medium">
                    <div class="difficulty-title">Medium Questions</div>
                    <div class="difficulty-score"><?php echo $medium_correct; ?>/<?php echo $medium_total; ?></div>
                    <div class="difficulty-total"><?php echo $medium_total > 0 ? round(($medium_correct / $medium_total) * 100) : 0; ?>% correct</div>
                </div>
                <?php endif; ?>
                
                <?php if ($hard_total > 0): ?>
                <div class="difficulty-card hard">
                    <div class="difficulty-title">Hard Questions</div>
                    <div class="difficulty-score"><?php echo $hard_correct; ?>/<?php echo $hard_total; ?></div>
                    <div class="difficulty-total"><?php echo $hard_total > 0 ? round(($hard_correct / $hard_total) * 100) : 0; ?>% correct</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Detailed Question Analysis -->
        <?php if (!empty($detailed_results)): ?>
        <div class="detailed-analysis">
            <h3><i class="fas fa-clipboard-list"></i> Detailed Question Analysis</h3>
            <div class="question-list">
                <?php foreach ($detailed_results as $index => $item): 
                    $status_class = '';
                    $status_text = '';
                    $status_badge_class = '';
                    
                    $user_answer = isset($item['user_answer']) ? intval($item['user_answer']) : 0;
                    $is_correct = isset($item['is_correct']) ? $item['is_correct'] : false;
                    
                    if ($user_answer == 0) {
                        $status_class = 'unanswered';
                        $status_text = 'Unanswered';
                        $status_badge_class = 'status-unanswered';
                    } elseif ($is_correct) {
                        $status_class = 'correct';
                        $status_text = 'Correct';
                        $status_badge_class = 'status-correct';
                    } else {
                        $status_class = 'wrong';
                        $status_text = 'Incorrect';
                        $status_badge_class = 'status-wrong';
                    }
                ?>
                <div class="question-item <?php echo $status_class; ?>">
                    <div class="question-header">
                        <span class="question-number">Question <?php echo $index + 1; ?></span>
                        <span class="question-status <?php echo $status_badge_class; ?>">
                            <?php echo $status_text; ?>
                        </span>
                    </div>
                    
                    <div class="question-text">
                        <?php echo htmlspecialchars($item['question'] ?? 'Question not available'); ?>
                    </div>
                    
                    <div class="options-review">
                        <?php 
                        // Safely get options
                        $options = [
                            1 => $item['option1'] ?? 'Option A not available',
                            2 => $item['option2'] ?? 'Option B not available',
                            3 => $item['option3'] ?? 'Option C not available',
                            4 => $item['option4'] ?? 'Option D not available'
                        ];
                        
                        $correct_answer = isset($item['correct_answer']) ? intval($item['correct_answer']) : 1;
                        
                        for ($opt = 1; $opt <= 4; $opt++): 
                            $option_class = '';
                            $badge_text = '';
                            
                            if ($opt == $correct_answer) {
                                $option_class = 'correct-answer';
                                $badge_text = '✓ Correct Answer';
                            }
                            
                            if ($user_answer == $opt) {
                                if ($opt == $correct_answer) {
                                    $option_class = 'correct-answer';
                                } else {
                                    $option_class = 'wrong-answer';
                                    $badge_text = '✗ Your Answer';
                                }
                            }
                        ?>
                        <div class="option-review <?php echo $option_class; ?>">
                            <span class="option-letter"><?php echo chr(64 + $opt); ?></span>
                            <span class="option-text"><?php echo htmlspecialchars($options[$opt]); ?></span>
                            <?php if (!empty($badge_text)): ?>
                            <span class="option-badge"><?php echo $badge_text; ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                    
                    <?php if (!empty($item['explanation']) && $status_class != 'correct'): ?>
                    <div class="explanation">
                        <h5><i class="fas fa-lightbulb"></i> Explanation</h5>
                        <p><?php echo htmlspecialchars($item['explanation']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Action Buttons -->
        <div class="actions">
            <a href="subject_selection.php" class="btn btn-primary">
                <i class="fas fa-redo"></i> Take Another Quiz
            </a>
            <a href="dashboard.php" class="btn btn-outline">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <?php if (isset($results['result_id'])): ?>
            <a href="result.php?id=<?php echo $results['result_id']; ?>" class="btn btn-success">
                <i class="fas fa-sync-alt"></i> Refresh Results
            </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
// Optional: Clear session results after viewing
// unset($_SESSION['quiz_results']);
?>