<?php
require_once __DIR__ . '/../config/config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

// 1. Completed Courses
$completed_stmt = $conn->prepare("SELECT COUNT(*) as completed FROM enrollments WHERE user_id = ? AND progress_percent = 100");
$completed_stmt->bind_param("i", $user_id);
$completed_stmt->execute();
$completed_count = $completed_stmt->get_result()->fetch_assoc()['completed'];

// 2. Learning Time (Mock for now, or sum up lesson durations if tracked)
$learning_time = "10h 30m"; 

// 3. Current Streak (Mock or calculate based on login logs)
$streak = "4 Days";

// 4. Total XP
$xp_stmt = $conn->prepare("SELECT SUM(c.xp_reward) as total_xp FROM courses c JOIN enrollments e ON c.id = e.course_id WHERE e.user_id = ? AND e.progress_percent = 100");
$xp_stmt->bind_param("i", $user_id);
$xp_stmt->execute();
$total_xp = $xp_stmt->get_result()->fetch_assoc()['total_xp'] ?? 0;

echo json_encode([
    'completed_courses' => (int)$completed_count,
    'learning_time' => $learning_time,
    'streak' => $streak,
    'xp' => (int)$total_xp
]);
?>
