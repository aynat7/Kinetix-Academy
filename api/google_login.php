<?php
session_start();
header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'No data received']);
    exit;
}

// In a production app, you would verify the JWT ID Token on the server side 
// using Google's public keys to ensure it's valid and not tampered with.
// For this localhost setup, we will trust the data sent from the client-side parsing (for demonstration).

$google_id = $input['sub'] ?? 'unknown_google_id';
$email = $input['email'] ?? '';
$name = $input['name'] ?? 'Google User';
$picture = $input['picture'] ?? '';

if (empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Email not found in Google data']);
    exit;
}

// Set session
$_SESSION['user_id'] = 'g_' . substr(md5($google_id), 0, 10); // Pseudo ID for Google user
$_SESSION['user_name'] = $name;
$_SESSION['user_email'] = $email;
$_SESSION['user_avatar'] = $picture;
$_SESSION['login_method'] = 'google';

echo json_encode(['success' => true]);
?>
