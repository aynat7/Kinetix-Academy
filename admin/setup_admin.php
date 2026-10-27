<?php
require '../config/config.php';

// 1. Connect
$mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

echo "<h2>Database Setup Script</h2>";

// 2. Add 'role' column if not exists
// MySQL doesn't have "ADD COLUMN IF NOT EXISTS" in older versions, 
// so we'll check if it exists first.
$colCheck = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'role'");
if ($colCheck && $colCheck->num_rows === 0) {
    $alter = "ALTER TABLE `users` ADD COLUMN `role` VARCHAR(20) NOT NULL DEFAULT 'student' AFTER `email`";
    if ($mysqli->query($alter)) {
        echo "<p style='color:green'>[SUCCESS] Added 'role' column to users table.</p>";
    } else {
        echo "<p style='color:red'>[ERROR] Failed to alter table: " . $mysqli->error . "</p>";
    }
} else {
    echo "<p style='color:blue'>[INFO] 'role' column already exists.</p>";
}

// 3. Insert or Update Admin User
$adminEmail = 'admin@kinetixacademy.com';
$adminPass = 'admin123';
$adminHash = password_hash($adminPass, PASSWORD_DEFAULT);

// Check if admin exists
$stmt = $mysqli->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $adminEmail);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Update existing
    echo "<p>[INFO] Admin user ($adminEmail) exists. Updating privileges...</p>";
    $stmt->close();
    $update = $mysqli->prepare("UPDATE users SET role = 'admin', password_hash = ? WHERE email = ?");
    $update->bind_param("ss", $adminHash, $adminEmail);
    $update->execute();
    echo "<p style='color:green'>[SUCCESS] Admin user updated.</p>";
} else {
    // Create new
    $stmt->close();
    $insert = $mysqli->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, skill_level) VALUES ('Super', 'Admin', ?, ?, 'admin', 'Expert')");
    $insert->bind_param("ss", $adminEmail, $adminHash);
    if ($insert->execute()) {
        echo "<p style='color:green'>[SUCCESS] Created new admin user.</p>";
    } else {
        echo "<p style='color:red'>[ERROR] Failed to create admin: " . $insert->error . "</p>";
    }
}

echo "<hr>";
echo "<p><strong>Credentials:</strong><br>Email: $adminEmail<br>Password: $adminPass</p>";
echo "<p><a href='login.html'>Go to Login</a></p>";

$mysqli->close();
?>
