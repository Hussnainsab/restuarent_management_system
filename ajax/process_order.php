<?php

session_start();

include '../includes/db_connect.php';
include '../includes/cors_handler.php';



header('Content-Type: application/json');



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);

    exit;

}



$data = json_decode(file_get_contents('php://input'), true);



if (!$data || empty($data['cart'])) {

    echo json_encode(['success' => false, 'message' => 'Empty cart.']);

    exit;

}



try {

    $pdo->beginTransaction();



    $order_number = $data['order_number'];

    $order_id = $data['order_id'] ?? null;

    $created_by = $_SESSION['user_id'] ?? null; // Get logged-in user ID



    if ($order_id) {

        // Update existing order

        $stmt = $pdo->prepare("UPDATE orders SET 

            table_id = ?, 

            staff_id = ?, 

            customer_name = ?, 

            customer_phone = ?, 

            order_type = ?, 

            payment_method = ?, 

            subtotal = ?, 

            tax = ?, 

            discount = ?, 

            grand_total = ?, 

            status = 'pending'

            WHERE id = ?");

        $stmt->execute([

            $data['table_id'] ?: null,

            $data['staff_id'] ?: null,

            $data['customer_name'] ?: null,

            $data['customer_phone'] ?: null,

            $data['order_type'],

            $data['payment_method'],

            $data['subtotal'],

            $data['tax'],

            $data['discount'] ?? 0,

            $data['grand_total'],

            $order_id

        ]);



        // Clear existing items to re-insert fresh

        $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$order_id]);

    } else {

        // Double check order number uniqueness for NEW orders

        $checkStmt = $pdo->prepare("SELECT id FROM orders WHERE order_number = ?");

        $checkStmt->execute([$order_number]);

        if ($checkStmt->fetch()) {

            $order_number .= '-' . rand(10, 99);

        }



        // 1. Insert Order

        $current_timestamp = date('Y-m-d H:i:s');

        $stmt = $pdo->prepare("INSERT INTO orders (order_number, table_id, staff_id, created_by, customer_name, customer_phone, order_type, payment_method, subtotal, tax, discount, grand_total, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");

        $stmt->execute([

            $order_number,

            $data['table_id'] ?: null,

            $data['staff_id'] ?: null,

            $created_by,

            $data['customer_name'] ?: null,

            $data['customer_phone'] ?: null,

            $data['order_type'],

            $data['payment_method'],

            $data['subtotal'],

            $data['tax'],

            $data['discount'] ?? 0,

            $data['grand_total'],

            $current_timestamp

        ]);

        $order_id = $pdo->lastInsertId();

    }





    // 2. Insert Order Items (Including timestamp for each item)

    $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, item_type, quantity, price, total, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");

    

    $batch_time = date('Y-m-d H:i:s');

    foreach ($data['cart'] as $item) {

        $item_id = $item['id'];

        $item_type = 'product';



        // Check if it's a deal

        if (strpos($item_id, 'deal_') === 0) {

            $item_type = 'deal';

            $item_id = str_replace('deal_', '', $item_id);

        }



        // Use item's original created_at if it exists (for old items), 

        // otherwise use current batch time for NEW items

        $item_created_at = (isset($item['created_at']) && !empty($item['created_at'])) ? $item['created_at'] : $batch_time;



        $item_stmt->execute([

            $order_id,

            $item_id,

            $item_type,

            $item['quantity'],

            $item['price'],

            $item['price'] * $item['quantity'],

            $item_created_at

        ]);

    }



    $pdo->commit();



    echo json_encode(['success' => true, 'order_id' => $order_id]);



} catch (Exception $e) {

    if ($pdo->inTransaction()) $pdo->rollBack();

    echo json_encode(['success' => false, 'message' => $e->getMessage()]);

}

?>

