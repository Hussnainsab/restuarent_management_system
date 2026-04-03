<?php
include '../includes/db_connect.php';
include '../includes/cors_handler.php';


header('Content-Type: application/json');

$search = isset($_GET['search']) ? $_GET['search'] : '';
$category_id = isset($_GET['category']) ? $_GET['category'] : '';

// Get Deals Category ID
$stmt = $pdo->prepare("SELECT id FROM categories WHERE name = 'DEALS'");
$stmt->execute();
$deals_cat = $stmt->fetchColumn();
$deals_cat_id = $deals_cat ? $deals_cat : -1;

$results = [];

// If category is NOT deals (or All Categories), fetch normal products
if ($category_id != $deals_cat_id) {
    $query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
    $params = [];

    if (!empty($search)) {
        $query .= " AND p.name LIKE ?";
        $params[] = "%" . $search . "%";
    }

    if (!empty($category_id) && $category_id !== 'all') { 
        $query .= " AND p.category_id = ?";
        $params[] = $category_id;
    }
    
    // If 'All' is selected (id=1 usually), we might want to exclude deals or include them. 
    // Standard products first.
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Logic to fetch Deals
// Fetch deals if:
// 1. Category is specfically DEALS
// 2. OR Category is "All" (assuming id 1 or empty) AND we are searching? 
//    (Usually deals should show in their own category or All if requested)
// Let's assume if category_id == 1 (All) or category_id == $deals_cat_id, we fetch deals.

if ($category_id == $deals_cat_id || $category_id === 'all') {
    $dealQuery = "SELECT id, name, price, image_url, deal_size, ingredients FROM deals WHERE 1=1";
    $dealParams = [];

    if (!empty($search)) {
        $dealQuery .= " AND name LIKE ?";
        $dealParams[] = "%" . $search . "%";
    }

    $dStmt = $pdo->prepare($dealQuery);
    $dStmt->execute($dealParams);
    $deals = $dStmt->fetchAll(PDO::FETCH_ASSOC);

    // Format deals to look like products for the frontend
    foreach ($deals as $deal) {
        // Map size to shortcut
        $sizeShort = $deal['deal_size'];
        if ($sizeShort == 'Small') $sizeShort = 'S';
        elseif ($sizeShort == 'Medium') $sizeShort = 'M';
        elseif ($sizeShort == 'Large') $sizeShort = 'L';

        $productFormat = [
            'id' => 'deal_' . $deal['id'], // Prefix to avoid collision
            'category_id' => $deals_cat_id,
            'name' => $deal['name'] . ' (' . $sizeShort . ')',
            'price' => $deal['price'],
            'stock' => 999, // Unlimited stock for deals
            'image_url' => $deal['image_url'],
            'category_name' => 'DEALS',
            'is_deal' => true,
            'ingredients' => $deal['ingredients'] // Extra info
        ];
        
        // If sorting mixed content, might simply append
        $results[] = $productFormat;
    }
}

echo json_encode($results);

?>
