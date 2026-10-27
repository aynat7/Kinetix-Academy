<?php
header('Content-Type: application/json');
require __DIR__ . '/../config/config.php';

$sql = "SELECT id, title, type, description, url FROM resources ORDER BY id DESC";
$result = $conn->query($sql);

$resources = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $resources[] = $row;
    }
}

echo json_encode($resources);
$conn->close();
?>
