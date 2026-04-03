<?php
session_start();
include '../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Get the timeout limit from request or default to 1 (testing)
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 1;

try {
    // We use UTC_TIMESTAMP or NOW() depending on your DB config. 
    // Using simple subtraction and TIMESTAMPDIFF for better compatibility.
    $stmt = $pdo->prepare("SELECT order_number, created_at, order_type, table_id,
                          TIMESTAMPDIFF(MINUTE, created_at, CURRENT_TIMESTAMP()) as minutes_ago 
                          FROM orders 
                          WHERE status = 'pending' 
                          AND created_at <= DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL ? MINUTE)
                          ORDER BY created_at ASC");
    $stmt->execute([$limit]);
    $timeouts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'timeouts' => $timeouts
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
