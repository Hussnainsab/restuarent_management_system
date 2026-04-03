<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Get filter parameters
$user_id = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$filter_type = $_GET['filter_type'] ?? 'daily';

// Build query based on filter
$whereClauses = ["o.status = 'completed'"];
if ($user_id) {
    $whereClauses[] = "o.created_by = " . intval($user_id);
}

if ($filter_type == 'daily') {
    $whereClauses[] = "DATE(o.created_at) = '" . $date_from . "'";
} elseif ($filter_type == 'monthly') {
    $whereClauses[] = "MONTH(o.created_at) = MONTH('" . $date_from . "') AND YEAR(o.created_at) = YEAR('" . $date_from . "')";
} elseif ($filter_type == 'custom') {
    $whereClauses[] = "DATE(o.created_at) BETWEEN '" . $date_from . "' AND '" . $date_to . "'";
}

$whereSQL = implode(' AND ', $whereClauses);

// Fetch sales data
$stmt = $pdo->query("SELECT o.*, u.full_name as cashier_name 
                     FROM orders o 
                     LEFT JOIN users u ON o.created_by = u.id 
                     WHERE $whereSQL
                     ORDER BY o.created_at DESC");
$orders = $stmt->fetchAll();

// Calculate totals
$total_sales = array_sum(array_column($orders, 'grand_total'));
$total_orders = count($orders);

// Fetch all users for dropdown
$users = $pdo->query("SELECT id, full_name FROM users ORDER BY full_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Sales Report | Antigravity RMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .filter-card { background: rgba(37, 40, 54, 0.8); border-radius: 20px; padding: 30px; border: 1px solid var(--border-color); margin-bottom: 25px; }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .form-control { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 8px; color: #fff; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: linear-gradient(135deg, var(--accent), var(--gold)); padding: 25px; border-radius: 16px; text-align: center; }
        .stat-card h3 { font-size: 2rem; margin: 10px 0; }
        .admin-table { width: 100%; border-collapse: collapse; background: rgba(37, 40, 54, 0.7); border-radius: 16px; overflow: hidden; margin-top: 20px; }
        .admin-table th, .admin-table td { padding: 15px; text-align: left; border-bottom: 1px solid var(--border-color); }
        .admin-table th { background: rgba(255, 255, 255, 0.05); color: var(--accent); }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>User Sales Report</h1>
            </header>

            <div class="filter-card">
                <h3 style="margin-bottom: 20px;">Filter Sales</h3>
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div>
                            <label style="display: block; margin-bottom: 5px; color: var(--text-muted);">User</label>
                            <select name="user_id" class="form-control">
                                <option value="">All Users</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?php echo $u['id']; ?>" <?php echo $user_id == $u['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($u['full_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 5px; color: var(--text-muted);">Filter Type</label>
                            <select name="filter_type" id="filter_type" class="form-control" onchange="toggleDateInputs()">
                                <option value="daily" <?php echo $filter_type == 'daily' ? 'selected' : ''; ?>>Daily</option>
                                <option value="monthly" <?php echo $filter_type == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                                <option value="custom" <?php echo $filter_type == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                            </select>
                        </div>
                        <div id="date-from-group">
                            <label style="display: block; margin-bottom: 5px; color: var(--text-muted);">Date From</label>
                            <input type="date" name="date_from" value="<?php echo $date_from; ?>" class="form-control">
                        </div>
                        <div id="date-to-group" style="display: <?php echo $filter_type == 'custom' ? 'block' : 'none'; ?>;">
                            <label style="display: block; margin-bottom: 5px; color: var(--text-muted);">Date To</label>
                            <input type="date" name="date_to" value="<?php echo $date_to; ?>" class="form-control">
                        </div>
                    </div>
                    <button type="submit" class="pay-btn" style="width: auto; padding: 10px 30px;">Apply Filter</button>
                </form>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <p style="font-size: 0.9rem; opacity: 0.9;">Total Orders</p>
                    <h3><?php echo $total_orders; ?></h3>
                </div>
                <div class="stat-card">
                    <p style="font-size: 0.9rem; opacity: 0.9;">Total Sales</p>
                    <h3>Rs. <?php echo number_format($total_sales, 2); ?></h3>
                </div>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Cashier</th>
                        <th>Date</th>
                        <th>Order Type</th>
                        <th>Payment</th>
                        <th>Discount</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr><td colspan="7" style="text-align: center; padding: 30px;">No orders found</td></tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($order['cashier_name'] ?: 'N/A'); ?></td>
                            <td><?php echo date('d M Y h:i A', strtotime($order['created_at'])); ?></td>
                            <td><?php echo $order['order_type']; ?></td>
                            <td><?php echo $order['payment_method']; ?></td>
                            <td style="color: var(--gold);">Rs. <?php echo number_format($order['discount'] ?? 0, 2); ?></td>
                            <td style="color: var(--accent); font-weight: bold;">Rs. <?php echo number_format($order['grand_total'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </main>
    </div>

    <script>
        function toggleDateInputs() {
            const filterType = document.getElementById('filter_type').value;
            const dateToGroup = document.getElementById('date-to-group');
            dateToGroup.style.display = filterType === 'custom' ? 'block' : 'none';
        }
    </script>
</body>
</html>
