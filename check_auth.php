<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/cors_handler.php';

header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, full_name, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo json_encode([
                'success' => true,
                'authenticated' => true,
                'user' => $user
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'authenticated' => false
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'authenticated' => false,
            'message' => 'Database error'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'authenticated' => false
    ]);
}
?>
