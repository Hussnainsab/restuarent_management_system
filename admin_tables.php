<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_table'])) {
    $table_number = $_POST['table_number'];
    try {
        $stmt = $pdo->prepare("INSERT INTO restaurant_tables (table_number) VALUES (?)");
        $stmt->execute([$table_number]);
        $message = "Table added successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM restaurant_tables WHERE id = ?")->execute([$id]);
    header('Location: admin_tables.php');
    exit();
}

$stmt = $pdo->query("SELECT 
    t.*, 
    COALESCE(SUM(o.grand_total), 0) as total_sales,
    COUNT(o.id) as total_orders
    FROM restaurant_tables t 
    LEFT JOIN orders o ON t.id = o.table_id 
    GROUP BY t.id 
    ORDER BY t.table_number ASC");
$tables = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tables</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-card {
            background: rgba(37, 40, 54, 0.8);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
        }
        .table-list {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .table-list th, .table-list td {
            text-align: left;
            padding: 15px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .table-list th { color: var(--text-muted); font-weight: 500; }
        .form-input {
            padding: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            color: #fff;
            margin-right: 10px;
        }
        .btn-add {
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Manage Tables</h1>
            </header>

            <div class="admin-card">
                <h3>Add New Table</h3>
                <?php if ($message): ?>
                    <p style="color: var(--accent); margin-bottom: 15px;"><?php echo $message; ?></p>
                <?php endif; ?>
                <form method="POST">
                    <input type="text" name="table_number" class="form-input" placeholder="Table Number (e.g. Table 6)" required>
                    <button type="submit" name="add_table" class="btn-add">Add Table</button>
                </form>
            </div>

            <div class="admin-card">
                <h3>Existing Tables</h3>
                <table class="table-list">
                    <thead>
                        <tr>
                            <th>Table Number</th>
                            <th>Status</th>
                            <th>Total Orders</th>
                            <th>Total Sales</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tables as $table): ?>
                        <tr>
                            <td style="font-weight: 500; color: #fff;"><?php echo htmlspecialchars($table['table_number']); ?></td>
                            <td>
                                <span class="badge" style="background: <?php echo $table['status'] == 'available' ? 'rgba(0, 209, 178, 0.1)' : 'rgba(234, 124, 105, 0.1)'; ?>; color: <?php echo $table['status'] == 'available' ? 'var(--accent)' : 'var(--red)'; ?>; padding: 5px 10px; border-radius: 5px;">
                                    <?php echo ucfirst($table['status']); ?>
                                </span>
                            </td>
                            <td><?php echo $table['total_orders']; ?></td>
                            <td style="color: var(--accent); font-weight: bold;">Rs. <?php echo number_format($table['total_sales'], 2); ?></td>
                            <td>
                                <a href="?delete=<?php echo $table['id']; ?>" style="color: var(--red);" onclick="return confirm('Delete this table?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>
</body>
</html>
