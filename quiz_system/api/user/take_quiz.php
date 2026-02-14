<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth();

$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$quiz_mode = isset($_GET['mode']) ? sanitize($_GET['mode']) : 'practice';

// Validate subject
if ($subject_id <= 0) {
    $_SESSION['error'] = 'Invalid subject selected';
    redirect('subject_selection.php');
}

// Get subject details
$subject_sql = "SELECT * FROM subjects WHERE id = ? AND is_active = 1";
$stmt = $conn->prepare($subject_sql);
$stmt->bind_param("i", $subject_id);
$stmt->execute();
$subject = $stmt->get_result()->fetch_assoc();

if (!$subject) {
    $_SESSION['error'] = 'Subject not found or inactive';
    redirect('subject_selection.php');
}

// Check if quiz_sessions table exists
$table_check = $conn->query("SHOW TABLES LIKE 'quiz_sessions'");
$quiz_sessions_exists = ($table_check && $table_check->num_rows > 0);

// Get random questions for the quiz
$questions_sql = "SELECT * FROM quiz_questions 
                 WHERE subject_id = ? 
                 ORDER BY RAND() 
                 LIMIT " . MAX_QUESTIONS_PER_QUIZ;
$questions_stmt = $conn->prepare($questions_sql);
$questions_stmt->bind_param("i", $subject_id);
$questions_stmt->execute();
$questions_result = $questions_stmt->get_result();

$questions = [];
while ($row = $questions_result->fetch_assoc()) {
    $questions[] = $row;
}

if (count($questions) < 1) {
    $_SESSION['error'] = 'No questions available for this subject';
    redirect('subject_selection.php');
}

$total_questions = count($questions);
$current_question = 0;
$time_limit = $quiz_mode === 'timed' ? 1800 : 0; // 30 minutes for timed mode
$time_remaining = $time_limit;

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        die('Invalid security token');
    }
    
    $answers = isset($_POST['answers']) ? $_POST['answers'] : [];
    
    $correct = 0;
    $wrong = 0;
    $unanswered = 0;
    $detailed_results = [];
    
    // Calculate results
    foreach ($questions as $index => $question) {
        $question_id = $question['id'];
        $selected_answer = isset($answers[$question_id]) ? intval($answers[$question_id]) : 0;
        
        $is_correct = ($selected_answer == $question['correct_answer']);
        
        if ($selected_answer == 0) {
            $unanswered++;
        } elseif ($is_correct) {
            $correct++;
        } else {
            $wrong++;
        }
        
        $detailed_results[] = [
            'question_id' => $question_id,
            'question' => $question['question'],
            'selected_answer' => $selected_answer,
            'correct_answer' => $question['correct_answer'],
            'is_correct' => $is_correct,
            'explanation' => $question['explanation'] ?? '',
            'options' => [
                1 => $question['option1'],
                2 => $question['option2'],
                3 => $question['option3'],
                4 => $question['option4']
            ]
        ];
    }
    
    $score = $correct;
    $percentage = calculatePercentage($correct, $total_questions);
    
    // Save result to database
    $result_sql = "INSERT INTO results (user_id, subject_id, total_questions, correct_answers, wrong_answers, score, percentage, time_taken) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $result_stmt = $conn->prepare($result_sql);
    $time_taken = $time_limit > 0 ? ($time_limit - $time_remaining) : 0;
    $result_stmt->bind_param("iiiiidii", $_SESSION['user_id'], $subject_id, $total_questions, $correct, $wrong, $score, $percentage, $time_taken);
    $result_stmt->execute();
    $result_id = $conn->insert_id;
    
    // Save detailed responses if table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'user_responses'");
    if ($table_check && $table_check->num_rows > 0) {
        $response_sql = "INSERT INTO user_responses (result_id, question_id, user_answer, is_correct) 
                        VALUES (?, ?, ?, ?)";
        $response_stmt = $conn->prepare($response_sql);
        
        foreach ($detailed_results as $response) {
            $is_correct_int = $response['is_correct'] ? 1 : 0;
            $response_stmt->bind_param("iiii", $result_id, $response['question_id'], $response['selected_answer'], $is_correct_int);
            $response_stmt->execute();
        }
    }
    
    // Store results in session for display
    $_SESSION['quiz_results'] = [
        'result_id' => $result_id,
        'subject_name' => $subject['name'],
        'subject_id' => $subject_id,
        'total' => $total_questions,
        'correct' => $correct,
        'wrong' => $wrong,
        'unanswered' => $unanswered,
        'percentage' => $percentage,
        'time_taken' => $time_taken,
        'detailed_results' => $detailed_results
    ];
    
    redirect('result.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $subject['name']; ?> Quiz - OMMI's QUIZ</title>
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
        
        .quiz-container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .quiz-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .quiz-header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .quiz-meta {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 15px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
        }
        
        .quiz-progress {
            padding: 20px 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .progress-bar {
            height: 10px;
            background: #e0e0e0;
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .progress-text {
            text-align: right;
            color: #666;
            font-size: 0.9rem;
        }
        
        .question-container {
            padding: 40px;
            display: none;
        }
        
        .question-container.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .question-number {
            font-size: 1.2rem;
            color: #667eea;
            font-weight: 600;
        }
        
        .question-difficulty {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .difficulty-easy {
            background: #d4edda;
            color: #155724;
        }
        
        .difficulty-medium {
            background: #fff3cd;
            color: #856404;
        }
        
        .difficulty-hard {
            background: #f8d7da;
            color: #721c24;
        }
        
        .question-text {
            font-size: 1.3rem;
            line-height: 1.6;
            color: #333;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .options-container {
            display: grid;
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .option-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .option-item:hover {
            background: #e9ecef;
            border-color: #667eea;
        }
        
        .option-item.selected {
            background: #e3f2fd;
            border-color: #667eea;
        }
        
        .option-letter {
            width: 35px;
            height: 35px;
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #495057;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .option-item.selected .option-letter {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }
        
        .option-text {
            flex: 1;
            font-size: 1.1rem;
            color: #495057;
        }
        
        .navigation-buttons {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a67d8;
            transform: translateY(-2px);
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
        
        .question-palette {
            background: #f8f9fa;
            padding: 20px 30px;
            border-top: 1px solid #e0e0e0;
        }
        
        .palette-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .palette-header h4 {
            color: #333;
        }
        
        #answeredCount {
            background: #28a745;
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .palette-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .palette-btn {
            width: 40px;
            height: 40px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            background: white;
            color: #495057;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .palette-btn:hover {
            border-color: #667eea;
        }
        
        .palette-btn.answered {
            background: #28a745;
            border-color: #28a745;
            color: white;
        }
        
        .palette-btn.current {
            background: #667eea;
            border-color: #667eea;
            color: white;
        }
        
        .legend {
            display: flex;
            gap: 20px;
            font-size: 0.9rem;
            color: #666;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .legend-color {
            width: 15px;
            height: 15px;
            border-radius: 4px;
        }
        
        .legend-color.answered { background: #28a745; }
        .legend-color.current { background: #667eea; }
        .legend-color.unanswered { background: #e0e0e0; }
        
        .timer {
            font-size: 1.2rem;
            font-weight: 600;
            color: #e74c3c;
        }
        
        @media (max-width: 768px) {
            .quiz-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .question-container {
                padding: 20px;
            }
            
            .navigation-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="quiz-container">
        <div class="quiz-header">
            <h1><?php echo $subject['name']; ?></h1>
            <div class="quiz-meta">
                <div class="meta-item">
                    <i class="fas fa-question-circle"></i>
                    <span><span id="currentQuestion">1</span> of <?php echo $total_questions; ?></span>
                </div>
                <?php if ($time_limit > 0): ?>
                <div class="meta-item">
                    <i class="fas fa-clock"></i>
                    <span class="timer" id="timer"><?php echo gmdate("i:s", $time_remaining); ?></span>
                </div>
                <?php endif; ?>
                <div class="meta-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span><?php echo ucfirst($quiz_mode); ?> Mode</span>
                </div>
            </div>
        </div>
        
        <div class="quiz-progress">
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width: <?php echo (1 / $total_questions) * 100; ?>%"></div>
            </div>
            <div class="progress-text">
                <span id="progressText">Question 1 of <?php echo $total_questions; ?></span>
            </div>
        </div>

        <form id="quizForm" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <?php foreach ($questions as $index => $question): ?>
            <div class="question-container <?php echo $index === 0 ? 'active' : ''; ?>" 
                 id="question-<?php echo $index; ?>">
                
                <div class="question-header">
                    <span class="question-number">Question <?php echo $index + 1; ?></span>
                    <?php if (isset($question['difficulty'])): ?>
                    <span class="question-difficulty difficulty-<?php echo $question['difficulty']; ?>">
                        <?php echo ucfirst($question['difficulty']); ?>
                    </span>
                    <?php endif; ?>
                </div>
                
                <div class="question-text">
                    <?php echo htmlspecialchars($question['question']); ?>
                </div>
                
                <div class="options-container">
                    <?php for ($i = 1; $i <= 4; $i++): ?>
                    <div class="option-item" onclick="selectOption(<?php echo $index; ?>, <?php echo $i; ?>)">
                        <div class="option-letter"><?php echo chr(64 + $i); ?></div>
                        <div class="option-text"><?php echo htmlspecialchars($question["option$i"]); ?></div>
                        <input type="radio" 
                               name="answers[<?php echo $question['id']; ?>]" 
                               value="<?php echo $i; ?>" 
                               id="q<?php echo $question['id']; ?>_<?php echo $i; ?>" 
                               style="display: none;">
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Navigation -->
            <div style="padding: 0 40px 30px 40px;">
                <div class="navigation-buttons">
                    <button type="button" class="btn btn-outline" id="prevBtn" onclick="prevQuestion()">
                        <i class="fas fa-arrow-left"></i> Previous
                    </button>
                    
                    <button type="button" class="btn btn-primary" id="nextBtn" onclick="nextQuestion()">
                        Next <i class="fas fa-arrow-right"></i>
                    </button>
                    
                    <button type="submit" class="btn btn-success" id="submitBtn" style="display: none;">
                        <i class="fas fa-paper-plane"></i> Submit Quiz
                    </button>
                </div>
            </div>
        </form>
        
        <!-- Question Palette -->
        <div class="question-palette">
            <div class="palette-header">
                <h4>Questions</h4>
                <span id="answeredCount">0/<?php echo $total_questions; ?></span>
            </div>
            
            <div class="palette-grid" id="paletteGrid">
                <?php for ($i = 0; $i < $total_questions; $i++): ?>
                <button type="button" class="palette-btn <?php echo $i === 0 ? 'current' : ''; ?>" 
                        onclick="jumpToQuestion(<?php echo $i; ?>)">
                    <?php echo $i + 1; ?>
                </button>
                <?php endfor; ?>
            </div>
            
            <div class="legend">
                <div class="legend-item">
                    <span class="legend-color answered"></span>
                    <span>Answered</span>
                </div>
                <div class="legend-item">
                    <span class="legend-color current"></span>
                    <span>Current</span>
                </div>
                <div class="legend-item">
                    <span class="legend-color unanswered"></span>
                    <span>Unanswered</span>
                </div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        let currentQuestion = 0;
        const totalQuestions = <?php echo $total_questions; ?>;
        let timeRemaining = <?php echo $time_remaining; ?>;
        let timerInterval = null;
        const answeredQuestions = new Array(totalQuestions).fill(false);
        
        document.addEventListener('DOMContentLoaded', function() {
            updateNavigation();
            updatePalette();
            
            <?php if ($time_limit > 0): ?>
            startTimer();
            <?php endif; ?>
            
            // Add click listeners to options
            document.querySelectorAll('.option-item').forEach(item => {
                item.addEventListener('click', function() {
                    const questionDiv = this.closest('.question-container');
                    const questionIndex = parseInt(questionDiv.id.split('-')[1]);
                    
                    // Remove selected class from siblings
                    questionDiv.querySelectorAll('.option-item').forEach(opt => {
                        opt.classList.remove('selected');
                    });
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    
                    // Check the radio button
                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) {
                        radio.checked = true;
                    }
                    
                    // Mark as answered
                    answeredQuestions[questionIndex] = true;
                    updatePalette();
                });
            });
        });
        
        function startTimer() {
            timerInterval = setInterval(() => {
                timeRemaining--;
                
                if (timeRemaining <= 0) {
                    clearInterval(timerInterval);
                    document.getElementById('quizForm').submit();
                    return;
                }
                
                const minutes = Math.floor(timeRemaining / 60);
                const seconds = timeRemaining % 60;
                document.getElementById('timer').textContent = 
                    `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeRemaining < 60) {
                    document.getElementById('timer').style.color = '#e74c3c';
                }
            }, 1000);
        }
        
        function selectOption(questionIndex, optionNumber) {
            const questionDiv = document.getElementById(`question-${questionIndex}`);
            questionDiv.querySelectorAll('.option-item').forEach(opt => {
                opt.classList.remove('selected');
            });
            
            const options = questionDiv.querySelectorAll('.option-item');
            options[optionNumber - 1].classList.add('selected');
            
            const radio = options[optionNumber - 1].querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
            
            answeredQuestions[questionIndex] = true;
            updatePalette();
        }
        
        function showQuestion(index) {
            if (index < 0 || index >= totalQuestions) return;
            
            document.querySelectorAll('.question-container').forEach(q => {
                q.classList.remove('active');
            });
            
            currentQuestion = index;
            document.getElementById(`question-${index}`).classList.add('active');
            
            updateNavigation();
            updatePalette();
            updateProgress();
        }
        
        function nextQuestion() {
            if (currentQuestion < totalQuestions - 1) {
                showQuestion(currentQuestion + 1);
            }
        }
        
        function prevQuestion() {
            if (currentQuestion > 0) {
                showQuestion(currentQuestion - 1);
            }
        }
        
        function jumpToQuestion(index) {
            showQuestion(index);
        }
        
        function updateNavigation() {
            document.getElementById('prevBtn').style.display = currentQuestion === 0 ? 'none' : 'inline-flex';
            
            if (currentQuestion === totalQuestions - 1) {
                document.getElementById('nextBtn').style.display = 'none';
                document.getElementById('submitBtn').style.display = 'inline-flex';
            } else {
                document.getElementById('nextBtn').style.display = 'inline-flex';
                document.getElementById('submitBtn').style.display = 'none';
            }
            
            document.getElementById('currentQuestion').textContent = currentQuestion + 1;
        }
        
        function updateProgress() {
            const progress = ((currentQuestion + 1) / totalQuestions) * 100;
            document.getElementById('progressFill').style.width = `${progress}%`;
            document.getElementById('progressText').textContent = 
                `Question ${currentQuestion + 1} of ${totalQuestions}`;
        }
        
        function updatePalette() {
            const answeredCount = answeredQuestions.filter(Boolean).length;
            document.getElementById('answeredCount').textContent = 
                `${answeredCount}/${totalQuestions}`;
            
            const paletteBtns = document.querySelectorAll('.palette-btn');
            paletteBtns.forEach((btn, index) => {
                btn.classList.remove('answered', 'current');
                
                if (index === currentQuestion) {
                    btn.classList.add('current');
                } else if (answeredQuestions[index]) {
                    btn.classList.add('answered');
                }
            });
        }
        
        // Form validation before submit
        document.getElementById('quizForm').addEventListener('submit', function(e) {
            const answered = answeredQuestions.filter(Boolean).length;
            if (answered < totalQuestions) {
                if (!confirm(`You have answered ${answered} out of ${totalQuestions} questions. Are you sure you want to submit?`)) {
                    e.preventDefault();
                }
            }
        });
        
        // Warn before leaving
        window.addEventListener('beforeunload', function(e) {
            if (answeredQuestions.some(Boolean)) {
                e.preventDefault();
                e.returnValue = 'Your progress will be lost. Are you sure?';
            }
        });
    </script>
</body>
</html>