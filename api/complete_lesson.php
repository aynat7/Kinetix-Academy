<?php
require_once __DIR__ . '/../config/config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$lesson_id = $data['lesson_id'] ?? 0;
$action = $data['action'] ?? 'complete'; // 'complete' or 'uncomplete'

if (!$lesson_id) {
    echo json_encode(['error' => 'Missing Lesson ID']);
    exit;
}

if ($action === 'complete') {
    $stmt = $conn->prepare("INSERT IGNORE INTO lesson_completions (user_id, lesson_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $lesson_id);
    $stmt->execute();
} else {
    $stmt = $conn->prepare("DELETE FROM lesson_completions WHERE user_id = ? AND lesson_id = ?");
    $stmt->bind_param("ii", $user_id, $lesson_id);
    $stmt->execute();
}

// Recalculate and update progress_percent in enrollments
// 1. Find course_id for this lesson
$stmt = $conn->prepare("SELECT course_id FROM lessons WHERE id = ?");
$stmt->bind_param("i", $lesson_id);
$stmt->execute();
$course_id = $stmt->get_result()->fetch_assoc()['course_id'];

if ($course_id) {
    // 2. Count total lessons
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM lessons WHERE course_id = ?");
    $stmt->bind_param("s", $course_id);
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];

    // 3. Count completed lessons
    $stmt = $conn->prepare("SELECT COUNT(*) as completed FROM lesson_completions lc JOIN lessons l ON lc.lesson_id = l.id WHERE lc.user_id = ? AND l.course_id = ?");
    $stmt->bind_param("is", $user_id, $course_id);
    $stmt->execute();
    $completed = $stmt->get_result()->fetch_assoc()['completed'];

    $progress = ($total > 0) ? round(($completed / $total) * 100) : 0;

    // 4. Update enrollment
    $stmt = $conn->prepare("UPDATE enrollments SET progress_percent = ? WHERE user_id = ? AND course_id = ?");
    $stmt->bind_param("iis", $progress, $user_id, $course_id);
    $stmt->execute();
}

echo json_encode(['status' => 'success', 'message' => 'Progress updated', 'progress' => $progress ?? 0]);
?>
