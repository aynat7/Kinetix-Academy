<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'User not logged in']);
    exit;
}

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
$course_id = $data['courseId'] ?? '';
$user_id = $_SESSION['user_id'];

if (empty($course_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Course ID is required']);
    exit;
}

// Check if course exists
$stmt = $conn->prepare("SELECT id FROM courses WHERE id = ?");
$stmt->bind_param("s", $course_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Course not found']);
    exit;
}
$stmt->close();

// Check if already enrolled
$stmt = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->bind_param("ss", $user_id, $course_id); // Change "is" to "ss"
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    echo json_encode(['status' => 'success', 'message' => 'Already enrolled']);
    exit;
}
$stmt->close();

// Enroll user
$stmt = $conn->prepare("INSERT INTO enrollments (user_id, course_id, progress_percent) VALUES (?, ?, 0)");
$stmt->bind_param("ss", $user_id, $course_id);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success', 'message' => 'Enrolled successfully']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Enrollment failed: ' . $conn->error]);
}

$stmt->close();
$conn->close();
?>
