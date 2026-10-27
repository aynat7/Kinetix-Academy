<?php
require_once __DIR__ . '/../config/config.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['xp' => 0]);
    exit;
}

$user_id = $_SESSION['user_id'];

// Sum up XP from courses that are 100% complete
$sql = "SELECT SUM(c.xp_reward) as total_xp 
        FROM courses c 
        JOIN enrollments e ON c.id = e.course_id 
        WHERE e.user_id = ? AND e.progress_percent = 100";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();

echo json_encode(['xp' => (int)($res['total_xp'] ?? 0)]);
?>
