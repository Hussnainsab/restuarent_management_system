<?php
session_start();
include '../includes/db_connect.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT o.*, t.table_number, u.full_name as waiter_name 
                        FROM orders o 
                        LEFT JOIN restaurant_tables t ON o.table_id = t.id 
                        LEFT JOIN employees u ON o.staff_id = u.id 
                        WHERE o.status = 'pending' 
                        ORDER BY o.id DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'orders' => $orders]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
