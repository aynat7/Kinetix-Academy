<?php
require_once __DIR__ . '/../config/config.php';
session_start();

// Admin check: require session role 'admin' or user_id == 1
$is_admin = false;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') $is_admin = true;
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] === 1) $is_admin = true;
if (!$is_admin) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Access denied']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
$action = $_GET['action'] ?? '';
if ($action === 'list_users') {
    $sql = "SELECT id, COALESCE(full_name, CONCAT(first_name, ' ', last_name)) AS name, email, skill_level, created_at FROM users ORDER BY id DESC";
    $res = $conn->query($sql);
    $out = ['users' => []];
    if ($res instanceof mysqli_result) {
        while ($row = $res->fetch_assoc()) {
            $out['users'][] = $row;
        }
    }
    echo json_encode($out);
    exit;
}

if ($action === 'list_courses') {
    $sql = "SELECT * FROM courses ORDER BY category, title";
    $res = $conn->query($sql);
    $courses = [];
    while($row = $res->fetch_assoc()) {
        $courses[] = $row;
    }
    echo json_encode(['courses' => $courses]);
    exit;
}

if ($action === 'save_course') {
    // Basic Add/Edit
    $data = json_decode(file_get_contents('php://input'), true);
    
    $id = $data['id'] ?? '';
    // If no ID, generate one based on category and random string or timestamp
    $isNew = empty($id);
    
    $cat = $data['category'] ?? 'dev';
    if ($isNew) {
        $id = $cat . '-' . substr(uniqid(), -4);
    }
    
    $title = $data['title'] ?? 'Untitled';
    $desc = $data['description'] ?? '';
    $level = $data['level'] ?? 'Beginner';
    $dur = $data['duration'] ?? '1h';
    $xp = (int)($data['xp'] ?? 100);
    $skills = $data['skills'] ?? '';
    $thumb = $data['thumbnail'] ?? '';
    
    // Prepare SQL
    if ($isNew) {
        $stmt = $conn->prepare("INSERT INTO courses (id, category, title, description, level, p_duration, xp_reward, skills_list, thumbnail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssiss", $id, $cat, $title, $desc, $level, $dur, $xp, $skills, $thumb);
    } else {
        $stmt = $conn->prepare("UPDATE courses SET category=?, title=?, description=?, level=?, p_duration=?, xp_reward=?, skills_list=?, thumbnail=? WHERE id=?");
        $stmt->bind_param("sssssisss", $cat, $title, $desc, $level, $dur, $xp, $skills, $thumb, $id);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'id' => $id]);
    } else {
        echo json_encode(['error' => 'Database error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if ($action === 'delete_course') {
    $id = $_GET['id'] ?? '';
    if (!$id) {
         echo json_encode(['error' => 'Missing ID']); 
         exit;
    }
    $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->bind_param("s", $id);
    if($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
         echo json_encode(['error' => 'Delete failed: ' . $stmt->error]); 
    }
    $stmt->close();
    exit;
}

if ($action === 'list_enrollments') {
    $sql = "SELECT e.enrolled_at, e.progress_percent, u.email, c.title as course_title 
            FROM enrollments e 
            JOIN users u ON e.user_id = u.id 
            JOIN courses c ON e.course_id = c.id 
            ORDER BY e.enrolled_at DESC LIMIT 50";
    $res = $conn->query($sql);
    $data = [];
    while($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode(['enrollments' => $data]);
    exit;
}

if ($action === 'list_lessons') {
    $courseId = $_GET['course_id'] ?? '';
    if (!$courseId) {
        echo json_encode(['error' => 'Missing Course ID']);
        exit;
    }
    $stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_index ASC");
    $stmt->bind_param("s", $courseId);
    $stmt->execute();
    $res = $stmt->get_result();
    $lessons = [];
    while($row = $res->fetch_assoc()) {
        $lessons[] = $row;
    }
    echo json_encode(['lessons' => $lessons]);
    exit;
}

if ($action === 'save_lesson') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        echo json_encode(['error' => 'Invalid JSON input']);
        exit;
    }
    
    $id = $data['id'] ?? '';
    $courseId = $data['course_id'] ?? '';
    $title = $data['title'] ?? 'Untitled Lesson';
    $videoUrl = $data['video_url'] ?? '';
    $pdfUrl = $data['pdf_url'] ?? '';
    $desc = $data['description'] ?? '';
    $order = (int)($data['order_index'] ?? 0);

    if (!$courseId) {
        echo json_encode(['error' => 'Missing Course ID']);
        exit;
    }

    if (empty($id)) {
        $stmt = $conn->prepare("INSERT INTO lessons (course_id, title, description, video_url, pdf_url, order_index) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $courseId, $title, $desc, $videoUrl, $pdfUrl, $order);
    } else {
        $stmt = $conn->prepare("UPDATE lessons SET title=?, description=?, video_url=?, pdf_url=?, order_index=? WHERE id=?");
        $stmt->bind_param("ssssii", $title, $desc, $videoUrl, $pdfUrl, $order, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if ($action === 'delete_lesson') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) {
        echo json_encode(['error' => 'Missing ID']);
        exit;
    }
    $stmt = $conn->prepare("DELETE FROM lessons WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['error' => 'Delete failed: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if ($action === 'list_resources') {
    $res = $conn->query("SELECT * FROM resources ORDER BY id DESC");
    $resources = [];
    while($row = $res->fetch_assoc()) {
        $resources[] = $row;
    }
    echo json_encode(['resources' => $resources]);
    exit;
}

if ($action === 'save_resource') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    $title = $data['title'] ?? '';
    $type = $data['type'] ?? 'link';
    $desc = $data['description'] ?? '';
    $url = $data['url'] ?? '';

    if (empty($id)) {
        $stmt = $conn->prepare("INSERT INTO resources (title, type, description, url) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $type, $desc, $url);
    } else {
        $stmt = $conn->prepare("UPDATE resources SET title=?, type=?, description=?, url=? WHERE id=?");
        $stmt->bind_param("ssssi", $title, $type, $desc, $url, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['error' => 'Database error: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

if ($action === 'delete_resource') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare("DELETE FROM resources WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['error' => 'Delete failed: ' . $stmt->error]);
    }
    $stmt->close();
    exit;
}

echo json_encode(['error' => 'Unknown action']);

?>
