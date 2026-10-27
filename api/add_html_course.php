<?php
require '../config/config.php';

// 1. Check if 'resources_json' column exists
$colCheck = $conn->query("SHOW COLUMNS FROM `courses` LIKE 'resources_json'");
if ($colCheck->num_rows == 0) {
    if ($conn->query("ALTER TABLE `courses` ADD COLUMN `resources_json` TEXT DEFAULT NULL")) {
        echo "Added 'resources_json' column.<br>";
    } else {
        echo "Error adding column: " . $conn->error . "<br>";
    }
} else {
    echo "'resources_json' column already exists.<br>";
}

// 2. Prepare HTML Course Data
$id = 'dev-html-1';
$category = 'dev';
$title = 'HTML5 Mastery';
$level = 'Beginner';
$icon = 'fab fa-html5';
$desc = 'Become a master of the web core language. Learn semantic HTML, accessibility, and modern best practices.';
$duration = '5h';
$lessons = 12;
$xp = 500;
$skills = 'HTML5,Semantic Web,Accessibility';
$resources = json_encode([
    [
        'title' => 'HTML5 Cheatsheet',
        'url' => 'assets/docs/html5_cheatsheet.html',
        'type' => 'document'
    ]
]);

// 3. Insert or Update Course
$stmt = $conn->prepare("INSERT INTO courses (id, category, title, level, icon_class, description, p_duration, lesson_count, xp_reward, skills_list, resources_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=?, description=?, resources_json=?");
$stmt->bind_param("sssssssiisssss", $id, $category, $title, $level, $icon, $desc, $duration, $lessons, $xp, $skills, $resources, $title, $desc, $resources);

if ($stmt->execute()) {
    echo "HTML5 Course added/updated successfully!";
} else {
    echo "Error inserting course: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
