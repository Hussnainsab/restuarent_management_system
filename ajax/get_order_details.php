<?php
session_start();
include '../includes/db_connect.php';

header('Content-Type: application/json');

if (!isset($_GET['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID required.']);
    exit;
}

$order_id = $_GET['order_id'];

try {
    $stmt = $pdo->prepare("SELECT o.*, t.table_number FROM orders o LEFT JOIN restaurant_tables t ON o.table_id = t.id WHERE o.id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    $item_stmt = $pdo->prepare("SELECT oi.quantity, oi.price, oi.total, oi.item_type, oi.created_at,
                                CASE 
                                    WHEN oi.item_type = 'deal' THEN CONCAT('deal_', d.id)
                                    ELSE p.id 
                                END as product_id,
                                CASE 
                                    WHEN oi.item_type = 'deal' THEN CONCAT(d.name, ' (', d.deal_size, ')')
                                    ELSE p.name 
                                END as product_name,
                                CASE 
                                    WHEN oi.item_type = 'deal' THEN d.image_url
                                    ELSE p.image_url 
                                END as image_url
                                FROM order_items oi 
                                LEFT JOIN products p ON oi.product_id = p.id AND oi.item_type = 'product'
                                LEFT JOIN deals d ON oi.product_id = d.id AND oi.item_type = 'deal'
                                WHERE oi.order_id = ?");
    $item_stmt->execute([$order_id]);
    $items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

    $order['items'] = $items;

    echo json_encode(['success' => true, 'order' => $order]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
