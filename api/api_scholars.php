<?php
require_once __DIR__ . '/../config/config.php';
session_start();

header('Content-Type: application/json; charset=utf-8');

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Use existing connection from config.php
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

// Fetch newest 5 users
// We'll calculate a theoretical "XP" based on id * 100 for fun/demo purposes, 
// or use skill_level if available.
$sql = "SELECT id, first_name, last_name, skill_level, created_at FROM users ORDER BY id DESC LIMIT 5";
$result = $conn->query($sql);

$scholars = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Create a display name
        $name = $row['first_name'] . ' ' . $row['last_name'];
        
        // Generate a consistent avatar URL (using UI Avatars or similar for placeholders)
        // or just use a generic local image
        $avatar = "https://ui-avatars.com/api/?name=" . urlencode($name) . "&background=random";

        // Mock XP based on ID (just so numbers are different) or Skill Level
        $xp = 500 + ($row['id'] * 50);

        $scholars[] = [
            'id' => $row['id'],
            'name' => htmlspecialchars($name), // Sanitize for output
            'skill' => htmlspecialchars($row['skill_level'] ?? 'Beginner'), // Sanitize for output
            'xp' => $xp,
            'joined' => htmlspecialchars(date('M j, Y', strtotime($row['created_at']))), // Sanitize for output
            'avatar' => htmlspecialchars($avatar), // Sanitize for output
            'isMe' => ($row['id'] == $_SESSION['user_id'])
        ];
    }
} else {
    // If query fails, return empty or error
    // For now, empty array
}

$conn->close();

echo json_encode(['scholars' => $scholars]);
?>
