<?php
session_start();
include '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID required.']);
    exit;
}

try {
    // Mark as completed and update payment method
    $stmt = $pdo->prepare("UPDATE orders SET status = 'completed', payment_method = ? WHERE id = ?");
    $stmt->execute([
        $data['payment_method'] ?? 'Cash',
        $data['order_id']
    ]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
