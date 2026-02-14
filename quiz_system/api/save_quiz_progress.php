<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['session_id']) || !isset($data['csrf_token']) || !validateCSRFToken($data['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$session_id = intval($data['session_id']);
$answers = json_encode($data['answers']);
$current_question = intval($data['current_question']);
$time_remaining = intval($data['time_remaining']);

// Update session
$sql = "UPDATE quiz_sessions 
        SET answers_data = ?, 
            current_question = ?, 
            time_remaining = ?,
            updated_at = NOW()
        WHERE id = ? AND completed = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("siii", $answers, $current_question, $time_remaining, $session_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save progress']);
}
?>