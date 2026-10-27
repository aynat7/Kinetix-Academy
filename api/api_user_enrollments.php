<?php
// HIDE NOTICES/WARNINGS THAT BREAK JSON (Optional)
// error_reporting(0);
// ini_set('display_errors', 0);

session_start();
header('Content-Type: application/json');

// BUFFER OUTPUT TO CATCH WHITESPACE
ob_start();

require __DIR__ . '/../config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // Return empty list if not logged in, or error. 
    // For dashboard, getting empty list is safer than error 401 which might break UI loop.
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT c.*, e.progress_percent, e.last_accessed 
        FROM courses c 
        JOIN enrollments e ON c.id = e.course_id 
        WHERE e.user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$enrolled_courses = [];
while($row = $result->fetch_assoc()) {
    $course_id = $row['id'];
    
    // 1. Get total lessons count for this course
    $count_sql = "SELECT COUNT(*) as total FROM lessons WHERE course_id = ?";
    $c_stmt = $conn->prepare($count_sql);
    $c_stmt->bind_param("s", $course_id);
    $c_stmt->execute();
    $total_lessons = $c_stmt->get_result()->fetch_assoc()['total'];
    
    // 2. Get completed lessons count for this user and course
    $comp_sql = "SELECT COUNT(*) as completed FROM lesson_completions lc 
                 JOIN lessons l ON lc.lesson_id = l.id 
                 WHERE l.course_id = ? AND lc.user_id = ?";
    $cp_stmt = $conn->prepare($comp_sql);
    $cp_stmt->bind_param("si", $course_id, $user_id);
    $cp_stmt->execute();
    $completed_lessons = $cp_stmt->get_result()->fetch_assoc()['completed'];
    
    // Calculate progress
    $calc_progress = 0;
    if ($total_lessons > 0) {
        $calc_progress = round(($completed_lessons / $total_lessons) * 100);
    }
    
    // 3. Update the enrollment table with the latest progress so it's consistent
    if ($calc_progress != $row['progress_percent']) {
        $upd_sql = "UPDATE enrollments SET progress_percent = ? WHERE user_id = ? AND course_id = ?";
        $u_stmt = $conn->prepare($upd_sql);
        $u_stmt->bind_param("iis", $calc_progress, $user_id, $course_id);
        $u_stmt->execute();
    }

    // 4. Find the NEXT lesson (first incomplete one)
    $next_lesson = 'Course Completed';
    if ($calc_progress < 100) {
        $next_sql = "SELECT title FROM lessons 
                     WHERE course_id = ? AND id NOT IN (
                         SELECT lesson_id FROM lesson_completions WHERE user_id = ?
                     ) ORDER BY order_index ASC LIMIT 1";
        $n_stmt = $conn->prepare($next_sql);
        $n_stmt->bind_param("si", $course_id, $user_id);
        $n_stmt->execute();
        $n_res = $n_stmt->get_result()->fetch_assoc();
        if ($n_res) $next_lesson = $n_res['title'];
        else $next_lesson = 'Start Learning';
    }

    $row['skills'] = explode(',', $row['skills_list']);
    $course = [
        'id' => $row['id'],
        'cat' => $row['category'],
        'title' => $row['title'],
        'level' => $row['level'],
        'icon' => $row['icon_class'] ?: 'fas fa-book',
        'desc' => $row['description'],
        'duration' => $row['p_duration'],
        'xp' => (int)$row['xp_reward'],
        'skills' => $row['skills'],
        'thumbnail' => $row['thumbnail'] ?: '',
        'progress' => (int)$calc_progress,
        'next' => $next_lesson
    ];
    $enrolled_courses[] = $course;
}

// Clear any previous output (whitespace/warnings)
ob_end_clean();
echo json_encode($enrolled_courses);
$stmt->close();
$conn->close();
?>
