<?php
require_once __DIR__ . '/../config/config.php';
session_start();

// Simple API to fetch lessons for a specific course
header('Content-Type: application/json; charset=utf-8');

$courseId = $_GET['course_id'] ?? '';
if (!$courseId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing Course ID']);
    exit;
}

$user_id = $_SESSION['user_id'] ?? 0;

// Query to get lessons and check if they are completed by the current user
$sql = "SELECT l.id, l.title, l.video_url, l.pdf_url, l.description, l.order_index,
        (SELECT COUNT(*) FROM lesson_completions lc WHERE lc.lesson_id = l.id AND lc.user_id = ?) as is_completed
        FROM lessons l 
        WHERE l.course_id = ? 
        ORDER BY l.order_index ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $user_id, $courseId);
$stmt->execute();
$res = $stmt->get_result();

$lessons = [];
while($row = $res->fetch_assoc()) {
    $row['is_completed'] = (bool)$row['is_completed'];
    $lessons[] = $row;
}

echo json_encode($lessons);
?>
