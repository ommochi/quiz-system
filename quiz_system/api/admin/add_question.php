<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAuth(true); // Admin only

$success = '';
$error = '';

// Get all subjects for dropdown
$subjects = $conn->query("SELECT * FROM subjects ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = (int)$_POST['subject_id'];
    $question = sanitize($_POST['question']);
    $option1 = sanitize($_POST['option1']);
    $option2 = sanitize($_POST['option2']);
    $option3 = sanitize($_POST['option3']);
    $option4 = sanitize($_POST['option4']);
    $correct_answer = (int)$_POST['correct_answer'];
    $difficulty = sanitize($_POST['difficulty'] ?? 'medium');
    $explanation = sanitize($_POST['explanation'] ?? '');
    
    // Validation
    if (empty($subject_id) || empty($question) || empty($option1) || empty($option2) || 
        empty($option3) || empty($option4) || empty($correct_answer)) {
        $error = "All fields are required!";
    } else {
        // Insert question
        $sql = "INSERT INTO quiz_questions (subject_id, question, option1, option2, option3, option4, 
                correct_answer, difficulty, explanation, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssssiss", $subject_id, $question, $option1, $option2, $option3, $option4, 
                         $correct_answer, $difficulty, $explanation);
        
        if ($stmt->execute()) {
            $success = "Question added successfully!";
            // Clear form
            $_POST = array();
        } else {
            $error = "Error adding question: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Question - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }
        
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 260px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid #34495e;
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .sidebar-header h2 i {
            color: #3498db;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 25px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover, .nav-item.active {
            background: #34495e;
            border-left-color: #3498db;
        }
        
        .nav-item i {
            width: 20px;
            text-align: center;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }
        
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .page-title h1 {
            font-size: 1.8rem;
            color: #2c3e50;
        }
        
        .page-title p {
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .admin-avatar {
            width: 45px;
            height: 45px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        /* Form Card */
        .form-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
        }
        
        .form-header h2 {
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #34495e;
            font-weight: 600;
            font-size: 0.95rem;
        }
        
        .required::after {
            content: " *";
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            font-family: inherit;
        }
        
        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        select.form-control {
            cursor: pointer;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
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
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
        }
        
        .difficulty-options {
            display: flex;
            gap: 20px;
        }
        
        .difficulty-radio {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        
        .difficulty-radio input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .info-text {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .preview-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        
        .preview-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-brain"></i> Quiz Admin</h2>
                <p style="color: #bdc3c7; margin-top: 10px;">
                    Welcome, <?php echo $_SESSION['admin_name'] ?? 'Admin'; ?>
                </p>
            </div>
            <div class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="manage_quiz.php" class="nav-item">
                    <i class="fas fa-question-circle"></i> Manage Questions
                </a>
                <a href="add_question.php" class="nav-item active">
                    <i class="fas fa-plus-circle"></i> Add Question
                </a>
                <a href="manage_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Manage Users
                </a>
                <a href="reports.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
                <a href="logout.php" class="nav-item" style="margin-top: 50px; color: #e74c3c;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div class="page-title">
                    <h1>Add New Question</h1>
                    <p>Create a new quiz question for your subjects</p>
                </div>
                <div class="admin-profile">
                    <div class="admin-avatar">
                        <?php echo strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card">
                <div class="form-header">
                    <h2><i class="fas fa-plus-circle" style="color: #3498db;"></i> Question Details</h2>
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

                <form method="POST" action="" id="questionForm">
                    <!-- Subject Selection -->
                    <div class="form-group">
                        <label class="required">Select Subject</label>
                        <select name="subject_id" class="form-control" required>
                            <option value="">-- Choose Subject --</option>
                            <?php while($subject = $subjects->fetch_assoc()): ?>
                            <option value="<?php echo $subject['id']; ?>" 
                                <?php echo (isset($_POST['subject_id']) && $_POST['subject_id'] == $subject['id']) ? 'selected' : ''; ?>>
                                <?php echo $subject['name']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- Question -->
                    <div class="form-group">
                        <label class="required">Question</label>
                        <textarea name="question" class="form-control" rows="3" 
                            placeholder="Enter your question here..." required><?php echo $_POST['question'] ?? ''; ?></textarea>
                    </div>

                    <!-- Options -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Option A</label>
                            <input type="text" name="option1" class="form-control" 
                                placeholder="Enter option A" 
                                value="<?php echo $_POST['option1'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="required">Option B</label>
                            <input type="text" name="option2" class="form-control" 
                                placeholder="Enter option B" 
                                value="<?php echo $_POST['option2'] ?? ''; ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Option C</label>
                            <input type="text" name="option3" class="form-control" 
                                placeholder="Enter option C" 
                                value="<?php echo $_POST['option3'] ?? ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="required">Option D</label>
                            <input type="text" name="option4" class="form-control" 
                                placeholder="Enter option D" 
                                value="<?php echo $_POST['option4'] ?? ''; ?>" required>
                        </div>
                    </div>

                    <!-- Correct Answer -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="required">Correct Answer</label>
                            <select name="correct_answer" class="form-control" required>
                                <option value="">-- Select Correct Answer --</option>
                                <option value="1" <?php echo (isset($_POST['correct_answer']) && $_POST['correct_answer'] == 1) ? 'selected' : ''; ?>>Option A</option>
                                <option value="2" <?php echo (isset($_POST['correct_answer']) && $_POST['correct_answer'] == 2) ? 'selected' : ''; ?>>Option B</option>
                                <option value="3" <?php echo (isset($_POST['correct_answer']) && $_POST['correct_answer'] == 3) ? 'selected' : ''; ?>>Option C</option>
                                <option value="4" <?php echo (isset($_POST['correct_answer']) && $_POST['correct_answer'] == 4) ? 'selected' : ''; ?>>Option D</option>
                            </select>
                        </div>

                        <!-- Difficulty Level -->
                        <div class="form-group">
                            <label>Difficulty Level</label>
                            <div class="difficulty-options">
                                <label class="difficulty-radio">
                                    <input type="radio" name="difficulty" value="easy" 
                                        <?php echo (!isset($_POST['difficulty']) || $_POST['difficulty'] == 'easy') ? 'checked' : ''; ?>>
                                    <span style="color: #27ae60;">Easy</span>
                                </label>
                                <label class="difficulty-radio">
                                    <input type="radio" name="difficulty" value="medium"
                                        <?php echo (isset($_POST['difficulty']) && $_POST['difficulty'] == 'medium') ? 'checked' : ''; ?>>
                                    <span style="color: #f39c12;">Medium</span>
                                </label>
                                <label class="difficulty-radio">
                                    <input type="radio" name="difficulty" value="hard"
                                        <?php echo (isset($_POST['difficulty']) && $_POST['difficulty'] == 'hard') ? 'checked' : ''; ?>>
                                    <span style="color: #e74c3c;">Hard</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Explanation -->
                    <div class="form-group">
                        <label>Explanation (Optional)</label>
                        <textarea name="explanation" class="form-control" rows="2" 
                            placeholder="Explain why this answer is correct..."><?php echo $_POST['explanation'] ?? ''; ?></textarea>
                        <div class="info-text">
                            <i class="fas fa-info-circle"></i> Students will see this explanation after answering
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Question
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <a href="manage_quiz.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </form>

                <!-- Live Preview -->
                <div class="preview-section">
                    <div class="preview-title">
                        <i class="fas fa-eye" style="color: #3498db;"></i>
                        <h3 style="color: #2c3e50;">Live Preview</h3>
                    </div>
                    <div id="preview-content" style="background: white; padding: 20px; border-radius: 8px;">
                        <p style="color: #7f8c8d;">Fill the form above to see preview...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Live preview functionality
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('questionForm');
        const previewContent = document.getElementById('preview-content');
        
        function updatePreview() {
            const subject = document.querySelector('select[name="subject_id"] option:checked')?.text || 'Not selected';
            const question = document.querySelector('textarea[name="question"]')?.value || 'No question entered';
            const option1 = document.querySelector('input[name="option1"]')?.value || 'Option A';
            const option2 = document.querySelector('input[name="option2"]')?.value || 'Option B';
            const option3 = document.querySelector('input[name="option3"]')?.value || 'Option C';
            const option4 = document.querySelector('input[name="option4"]')?.value || 'Option D';
            const correct = document.querySelector('select[name="correct_answer"] option:checked')?.text || 'Not selected';
            const difficulty = document.querySelector('input[name="difficulty"]:checked')?.value || 'medium';
            
            let difficultyColor = '#27ae60';
            if (difficulty === 'medium') difficultyColor = '#f39c12';
            if (difficulty === 'hard') difficultyColor = '#e74c3c';
            
            previewContent.innerHTML = `
                <div style="border-bottom: 2px solid #ecf0f1; padding-bottom: 15px; margin-bottom: 15px;">
                    <span style="background: #3498db; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px;">
                        ${subject}
                    </span>
                    <span style="background: ${difficultyColor}; color: white; padding: 5px 15px; border-radius: 20px; font-size: 12px; margin-left: 10px;">
                        ${difficulty.toUpperCase()}
                    </span>
                </div>
                <h4 style="color: #2c3e50; margin-bottom: 20px;">${question}</h4>
                <div style="display: grid; gap: 10px;">
                    <div style="padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #3498db;">
                        <strong>A.</strong> ${option1}
                    </div>
                    <div style="padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #3498db;">
                        <strong>B.</strong> ${option2}
                    </div>
                    <div style="padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #3498db;">
                        <strong>C.</strong> ${option3}
                    </div>
                    <div style="padding: 10px; background: #f8f9fa; border-radius: 5px; border-left: 4px solid #3498db;">
                        <strong>D.</strong> ${option4}
                    </div>
                </div>
                <div style="margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 5px; color: #155724;">
                    <strong>✓ Correct Answer:</strong> ${correct}
                </div>
            `;
        }

        // Update preview on input change
        form.addEventListener('input', updatePreview);
        form.addEventListener('change', updatePreview);
        
        // Initial preview
        updatePreview();
    });
    </script>
</body>
</html>