<?php
require_once __DIR__ . '/../config/config.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

$user_id = $_SESSION['user_id'] ?? 0;
$course_id = $_GET['course_id'] ?? '';

if (!$user_id || !$course_id) {
    echo json_encode(['enrolled' => false]);
    exit;
}

$stmt = $conn->prepare("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ?");
$stmt->bind_param("is", $user_id, $course_id);
$stmt->execute();
$res = $stmt->get_result();

echo json_encode(['enrolled' => ($res->num_rows > 0)]);
?>
