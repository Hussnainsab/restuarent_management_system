<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_expense'])) {
    $description = $_POST['description'];
    $category = $_POST['category'];
    $amount = $_POST['amount'];
    $date = $_POST['expense_date'] ?: date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("INSERT INTO expenses (description, category, amount, expense_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$description, $category, $amount, $date]);
        $message = "Expense added successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM expenses WHERE id = ?")->execute([$id]);
    header('Location: admin_expenses.php');
    exit();
}

$expenses = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC, id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Expenses</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-card { background: rgba(37, 40, 54, 0.8); border-radius: 20px; padding: 30px; margin-bottom: 30px; border: 1px solid var(--border-color); }
        .table-list { width: 100%; border-collapse: collapse; }
        .table-list th, .table-list td { text-align: left; padding: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .form-select { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 10px; color: #fff; margin-bottom: 15px; }
        .btn-add { background: var(--accent); color: #fff; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; width: 100%; font-weight: 600; }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Expense Management</h1>
            </header>

            <div style="display: grid; grid-template-columns: 350px 1fr; gap: 30px;">
                <div class="admin-card">
                    <h3>Add New Expense</h3>
                    <?php if ($message): ?>
                        <p style="color: var(--accent); margin-bottom: 15px;"><?php echo $message; ?></p>
                    <?php endif; ?>
                    <form method="POST">
                        <label style="color:var(--text-muted); font-size: 12px;">Description</label>
                        <input type="text" name="description" class="form-select" placeholder="Supplier Payment, Rent, etc." required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Category</label>
                        <input type="text" name="category" class="form-select" placeholder="Food, Utility, Fixed" required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Amount</label>
                        <input type="number" step="0.01" name="amount" class="form-select" placeholder="0.00" required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Date</label>
                        <input type="date" name="expense_date" class="form-select" value="<?php echo date('Y-m-d'); ?>">
                        
                        <button type="submit" name="add_expense" class="btn-add">Record Expense</button>
                    </form>
                </div>

                <div class="admin-card">
                    <h3>Expense History</h3>
                    <table class="table-list">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Category</th>
                                <th>Amount</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($expenses as $exp): ?>
                            <tr>
                                <td><?php echo $exp['expense_date']; ?></td>
                                <td><?php echo htmlspecialchars($exp['description']); ?></td>
                                <td><?php echo htmlspecialchars($exp['category']); ?></td>
                                <td style="color: var(--red);">Rs. <?php echo number_format($exp['amount'], 2); ?></td>
                                <td>
                                    <a href="?delete=<?php echo $exp['id']; ?>" style="color: var(--red);" onclick="return confirm('Delete this record?')"><i class="fas fa-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
