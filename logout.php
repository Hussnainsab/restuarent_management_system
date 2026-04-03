<?php
session_start();
require_once 'includes/cors_handler.php';

// Check if this is an API request
if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
    header('Content-Type: application/json');
    session_destroy();
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
} else {
    // Web request - redirect to login
    session_destroy();
    header('Location: login.php');
    exit();
}
?>
