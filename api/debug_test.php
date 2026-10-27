<?php
// api/debug_test.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "Current Dir: " . __DIR__ . "\n";
echo "Trying to include config...\n";

try {
    require __DIR__ . '/../config/config.php';
    echo "Config included successfully.\n";
} catch (Throwable $e) {
    echo "Error including config: " . $e->getMessage() . "\n";
    exit;
}

if (isset($conn)) {
    echo "Database connection object exists.\n";
    if ($conn->connect_error) {
        echo "Connection failed: " . $conn->connect_error . "\n";
    } else {
        echo "Connection successful.\n";
    }
} else {
    echo "\$conn variable not found.\n";
}
?>
