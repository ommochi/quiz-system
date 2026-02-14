<?php
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_GET['email'])) {
    echo json_encode(['exists' => false]);
    exit;
}

$email = sanitize($_GET['email']);

$sql = "SELECT id FROM users WHERE email = ? 
        UNION 
        SELECT id FROM admin WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $email, $email);
$stmt->execute();
$result = $stmt->get_result();

echo json_encode([
    'exists' => $result->num_rows > 0
]);
?>