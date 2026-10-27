<?php
/**
 * Kinetix Academy - Smart Configuration File
 * Automatically detects environment (Local vs Production)
 */

// 1. Detect Environment
$is_local = ($_SERVER['REMOTE_ADDR'] === '127.0.0.1' || $_SERVER['REMOTE_ADDR'] === '::1' || $_SERVER['SERVER_NAME'] === 'localhost');

if ($is_local) {
    // --- LOCAL HOSTING (XAMPP/WAMP) ---
    $db_host = "localhost";
    $db_user = "root";
    $db_pass = "";          // Default XAMPP
    $db_name = "smart_data";
    
    // Enable full error reporting for development
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    // --- PRODUCTION HOSTING (Free Host / InfinityFree / 000Webhost) ---
    // IMPORTANT: Replace the placeholders below with the details from your host's control panel.
    $db_host = "sqlXXX.yourhost.com";    // e.g., sql302.infinityfree.com
    $db_user = "if0_XXXXXXXX";          // Your database username
    $db_pass = "YourAccountPassword";   // Your database password
    $db_name = "if0_XXXXXXXX_name";     // Your database name
    
    // Hide errors from site visitors for security
    error_reporting(0);
    ini_set('display_errors', 0);
}

// 2. Establish Connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// 3. Handle Connection Errors
if ($conn->connect_error) {
    if ($is_local) {
        die("Database connection failed (Local): " . $conn->connect_error);
    } else {
        // Generic message for security on live site
        die("⚠️ We are experiencing technical difficulties. Please check back later.");
    }
}

// 4. Set Character Encoding (Ensures symbols and special chars display correctly)
$conn->set_charset("utf8mb4");

// 5. Global Settings
date_default_timezone_set('UTC');
?>
