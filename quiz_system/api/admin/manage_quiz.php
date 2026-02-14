<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireAuth(true);

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
$difficulty = isset($_GET['difficulty']) ? sanitize($_GET['difficulty']) : '';

// Build query
$where = [];
$params = [];
$types = '';

if ($search) {
    $where[] = "(question LIKE ? OR option1 LIKE ? OR option2 LIKE ? OR option3 LIKE ? OR option4 LIKE ?)";
    $search_term = "%$search%";
    $params = array_fill(0, 5, $search_term);
    $types = str_repeat('s', 5);
}

if ($subject_id > 0) {
    $where[] = "subject_id = ?";
    $params[] = $subject_id;
    $types .= 'i';
}

if ($difficulty) {
    $where[] = "difficulty = ?";
    $params[] = $difficulty;
    $types .= 's';
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get questions
$questions_sql = "SELECT q.*, s.name as subject_name 
                 FROM quiz_questions q 
                 JOIN subjects s ON q.subject_id = s.id 
                 $where_clause 
                 ORDER BY q.id DESC 
                 LIMIT ? OFFSET ?";
$types .= 'ii';
$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($questions_sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$questions = $stmt->get_result();

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM quiz_questions q $where_clause";
$count_stmt = $conn->prepare($count_sql);
if ($where) {
    $count_params = array_slice($params, 0, count($params) - 2);
    $count_types = substr($types, 0, -2);
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$total_count = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_count / $limit);

// Get subjects for filter
$subjects = $conn->query("SELECT * FROM subjects ORDER BY name");

// Handle delete
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    $delete_sql = "DELETE FROM quiz_questions WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $delete_id);
    
    if ($delete_stmt->execute()) {
        $_SESSION['success'] = 'Question deleted successfully';
    } else {
        $_SESSION['error'] = 'Error deleting question';
    }
    
    redirect('manage_quiz.php');
}

$page_title = 'Manage Quiz Questions';
include '../includes/header.php';
?>

<div class="admin-content">
    <div class="content-header">
        <h1>Manage Quiz Questions</h1>
        <a href="add_question.php" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Add New Question
        </a>
    </div>

    <!-- Filters -->
    <div class="filters-card">
        <form method="GET" action="" class="filters-form">
            <div class="filter-row">
                <div class="filter-group">
                    <input type="text" name="search" placeholder="Search questions..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           class="form-control">
                </div>
                
                <div class="filter-group">
                    <select name="subject_id" class="form-control">
                        <option value="">All Subjects</option>
                        <?php while ($subject = $subjects->fetch_assoc()): ?>
                        <option value="<?php echo $subject['id']; ?>" 
                                <?php echo $subject_id == $subject['id'] ? 'selected' : ''; ?>>
                            <?php echo $subject['name']; ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <select name="difficulty" class="form-control">
                        <option value="">All Difficulties</option>
                        <option value="easy" <?php echo $difficulty == 'easy' ? 'selected' : ''; ?>>Easy</option>
                        <option value="medium" <?php echo $difficulty == 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="hard" <?php echo $difficulty == 'hard' ? 'selected' : ''; ?>>Hard</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                
                <?php if ($search || $subject_id || $difficulty): ?>
                <a href="manage_quiz.php" class="btn btn-outline">
                    Clear Filters
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Questions Table -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Question</th>
                        <th>Subject</th>
                        <th>Difficulty</th>
                        <th>Correct Answer</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($question = $questions->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $question['id']; ?></td>
                        <td>
                            <div class="question-preview">
                                <?php echo substr(htmlspecialchars($question['question']), 0, 50); ?>
                                <?php if (strlen($question['question']) > 50): ?>...<?php endif; ?>
                            </div>
                        </td>
                        <td><?php echo $question['subject_name']; ?></td>
                        <td>
                            <span class="difficulty-badge difficulty-<?php echo $question['difficulty']; ?>">
                                <?php echo ucfirst($question['difficulty']); ?>
                            </span>
                        </td>
                        <td>
                            <?php 
                            $options = ['A', 'B', 'C', 'D'];
                            echo $options[$question['correct_answer'] - 1]; 
                            ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($question['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_question.php?id=<?php echo $question['id']; ?>" 
                                   class="btn btn-sm btn-outline" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?php echo $question['id']; ?>" 
                                   class="btn btn-sm btn-danger" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this question?');">
                                    <i class="fas fa-trash"></i>
                                </a>
                                <button class="btn btn-sm btn-info view-question" 
                                        data-question='<?php echo json_encode($question); ?>'
                                        title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($questions->num_rows == 0): ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            <div class="empty-state">
                                <i class="fas fa-question-circle"></i>
                                <p>No questions found</p>
                                <?php if ($search || $subject_id || $difficulty): ?>
                                <a href="manage_quiz.php" class="btn btn-outline">Clear Filters</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <ul>
                <?php if ($page > 1): ?>
                <li><a href="?page=<?php echo $page - 1; ?>&<?php echo http_build_query($_GET); ?>">&laquo;</a></li>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li <?php echo $i == $page ? 'class="active"' : ''; ?>>
                    <a href="?page=<?php echo $i; ?>&<?php echo http_build_query($_GET); ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                <li><a href="?page=<?php echo $page + 1; ?>&<?php echo http_build_query($_GET); ?>">&raquo;</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Question View Modal -->
<div class="modal" id="questionModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Question Details</h3>
            <button class="modal-close">&times;</button>
        </div>
        <div class="modal-body" id="questionDetails">
            <!-- Content loaded via JavaScript -->
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // View question details
    document.querySelectorAll('.view-question').forEach(button => {
        button.addEventListener('click', function() {
            const question = JSON.parse(this.dataset.question);
            showQuestionDetails(question);
        });
    });
    
    // Modal close
    document.querySelector('.modal-close').addEventListener('click', function() {
        document.getElementById('questionModal').classList.remove('active');
    });
    
    // Close modal on outside click
    document.getElementById('questionModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});

function showQuestionDetails(question) {
    const modal = document.getElementById('questionModal');
    const content = document.getElementById('questionDetails');
    
    // Format options
    const options = ['A', 'B', 'C', 'D'];
    const correctAnswer = options[question.correct_answer - 1];
    
    // Create HTML
    let html = `
        <div class="question-detail">
            <div class="detail-row">
                <strong>ID:</strong>
                <span>${question.id}</span>
            </div>
            <div class="detail-row">
                <strong>Subject:</strong>
                <span>${question.subject_name}</span>
            </div>
            <div class="detail-row">
                <strong>Difficulty:</strong>
                <span class="difficulty-badge difficulty-${question.difficulty}">
                    ${question.difficulty.charAt(0).toUpperCase() + question.difficulty.slice(1)}
                </span>
            </div>
            <div class="detail-row">
                <strong>Created:</strong>
                <span>${new Date(question.created_at).toLocaleDateString()}</span>
            </div>
            
            <div class="detail-section">
                <h4>Question:</h4>
                <p>${question.question}</p>
            </div>
            
            <div class="detail-section">
                <h4>Options:</h4>
                <div class="options-list">
                    <div class="option-item ${question.correct_answer === 1 ? 'correct' : ''}">
                        <strong>A:</strong> ${question.option1}
                    </div>
                    <div class="option-item ${question.correct_answer === 2 ? 'correct' : ''}">
                        <strong>B:</strong> ${question.option2}
                    </div>
                    <div class="option-item ${question.correct_answer === 3 ? 'correct' : ''}">
                        <strong>C:</strong> ${question.option3}
                    </div>
                    <div class="option-item ${question.correct_answer === 4 ? 'correct' : ''}">
                        <strong>D:</strong> ${question.option4}
                    </div>
                </div>
            </div>
            
            <div class="detail-section">
                <h4>Correct Answer:</h4>
                <div class="correct-answer">
                    <span class="answer-badge">${correctAnswer}</span>
                    <span>${question['option' + question.correct_answer]}</span>
                </div>
            </div>
            
            ${question.explanation ? `
            <div class="detail-section">
                <h4>Explanation:</h4>
                <p>${question.explanation}</p>
            </div>
            ` : ''}
        </div>
    `;
    
    content.innerHTML = html;
    modal.classList.add('active');
}
</script>

<style>
.admin-content {
    padding: 20px;
}

.content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.content-header h1 {
    margin: 0;
    color: #333;
    font-size: 1.8rem;
}

.filters-card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.filters-form .filter-row {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 15px;
    align-items: end;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group label {
    font-size: 0.9rem;
    color: #666;
    font-weight: 500;
}

.table-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    border: 1px solid #e9ecef;
}

.table-responsive {
    overflow-x: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table thead {
    background: #f8f9fa;
}

.data-table th {
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    border-bottom: 2px solid #e9ecef;
}

.data-table td {
    padding: 15px;
    border-bottom: 1px solid #e9ecef;
    vertical-align: middle;
}

.data-table tr:hover {
    background: #f8f9fa;
}

.question-preview {
    max-width: 300px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.difficulty-badge {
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

.action-buttons {
    display: flex;
    gap: 8px;
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.85rem;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
}

.empty-state i {
    font-size: 3rem;
    color: #dee2e6;
    margin-bottom: 15px;
}

.empty-state p {
    color: #666;
    margin-bottom: 15px;
}

.pagination {
    padding: 20px;
    display: flex;
    justify-content: center;
}

.pagination ul {
    display: flex;
    list-style: none;
    gap: 5px;
    margin: 0;
    padding: 0;
}

.pagination li a {
    display: block;
    padding: 8px 15px;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    color: #333;
    text-decoration: none;
    transition: all 0.3s ease;
}

.pagination li a:hover {
    background: #e9ecef;
}

.pagination li.active a {
    background: #667eea;
    border-color: #667eea;
    color: white;
}

/* Question Detail Modal */
.question-detail {
    padding: 10px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-section {
    margin-top: 20px;
}

.detail-section h4 {
    margin-bottom: 10px;
    color: #333;
}

.options-list {
    display: grid;
    gap: 10px;
}

.option-item {
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    border: 2px solid #e9ecef;
}

.option-item.correct {
    background: #d4edda;
    border-color: #28a745;
}

.correct-answer {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #d4edda;
    border-radius: 10px;
    border: 2px solid #28a745;
}

.answer-badge {
    width: 40px;
    height: 40px;
    background: #28a745;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
    flex-shrink: 0;
}

@media (max-width: 992px) {
    .filters-form .filter-row {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>