<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../config/config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$course_id = $data['courseId'] ?? '';
$progress = $data['progress'] ?? 0;

if (empty($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Course ID is required']);
    exit;
}

// Update progress in enrollments table
// Using ON DUPLICATE implicitly via the WHERE clause on existing record
$stmt = $conn->prepare("UPDATE enrollments SET progress_percent = ?, last_accessed = NOW() WHERE user_id = ? AND course_id = ?");
$stmt->bind_param("iis", $progress, $_SESSION['user_id'], $course_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'progress' => $progress]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to update progress']);
}

$stmt->close();
$conn->close();
?>
