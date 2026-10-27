<?php
// api/test_enrollments_cli.php
session_start();
$_SESSION['user_id'] = 1;

ob_start();
require __DIR__ . '/api_user_enrollments.php';
$output = ob_get_clean();

// Check if output is valid JSON
$json = json_decode($output);
if ($json === null && json_last_error() !== JSON_ERROR_NONE) {
    echo "INVALID JSON:\n";
    echo $output;
    exit(1);
} else {
    echo "VALID JSON:\n";
    echo $output;
    exit(0);
}
?>
