<?php
header('Content-Type: application/json');
require __DIR__ . '/../config/config.php';

$courseId = $_GET['id'] ?? '';

if ($courseId) {
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->bind_param("s", $courseId);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql = "SELECT * FROM courses";
    $result = $conn->query($sql);
}

$courses = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $row['skills'] = explode(',', $row['skills_list']);
        $course = [
            'id' => $row['id'],
            'cat' => $row['category'],
            'title' => $row['title'],
            'level' => $row['level'],
            'icon' => $row['icon_class'],
            'desc' => $row['description'],
            'duration' => $row['p_duration'],
            'lessons' => (int)$row['lesson_count'],
            'xp' => (int)$row['xp_reward'],
            'skills' => $row['skills'],
            'thumbnail' => $row['thumbnail'] ?: '',
            'resources' => json_decode($row['resources_json'] ?? '[]')
        ];
        
        if ($courseId) {
            echo json_encode($course);
            $stmt->close();
            $conn->close();
            exit;
        }
        $courses[] = $course;
    }
}

if ($courseId) {
    http_response_code(404);
    echo json_encode(['error' => 'Course not found']);
} else {
    echo json_encode($courses);
}

if (isset($stmt)) $stmt->close();
$conn->close();
?>
