<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_employee'])) {
    $name = $_POST['full_name'];
    $designation = $_POST['designation'];
    $phone = $_POST['phone'];
    $salary = $_POST['salary'];
    $join_date = $_POST['join_date'] ?: date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("INSERT INTO employees (full_name, designation, phone, salary, join_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $designation, $phone, $salary, $join_date]);
        $message = "Employee added successfully!";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM employees WHERE id = ?")->execute([$id]);
    header('Location: admin_employees.php');
    exit();
}

$employees = $pdo->query("SELECT * FROM employees ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees | RMS HRM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-card { background: rgba(37, 40, 54, 0.8); border-radius: 20px; padding: 30px; margin-bottom: 30px; border: 1px solid var(--border-color); }
        .table-list { width: 100%; border-collapse: collapse; }
        .table-list th, .table-list td { text-align: left; padding: 15px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .form-select { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 10px; color: #fff; margin-bottom: 15px; }
        .btn-add { background: var(--accent); color: #fff; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; width: 100%; font-weight: 600; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 11px; }
        .badge-active { background: rgba(0, 209, 178, 0.1); color: var(--accent); }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Employee Management</h1>
            </header>

            <div style="display: grid; grid-template-columns: 350px 1fr; gap: 30px;">
                <div class="admin-card">
                    <h3>Add New Employee</h3>
                    <?php if ($message): ?>
                        <p style="color: var(--accent); margin-bottom: 15px;"><?php echo $message; ?></p>
                    <?php endif; ?>
                    <form method="POST">
                        <label style="color:var(--text-muted); font-size: 12px;">Full Name</label>
                        <input type="text" name="full_name" class="form-select" placeholder="John Doe" required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Designation</label>
                        <input type="text" name="designation" class="form-select" placeholder="Chef, Waiter, etc." required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Phone Number</label>
                        <input type="text" name="phone" class="form-select" placeholder="+123456789">
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Monthly Salary</label>
                        <input type="number" step="0.01" name="salary" class="form-select" placeholder="0.00" required>
                        
                        <label style="color:var(--text-muted); font-size: 12px;">Join Date</label>
                        <input type="date" name="join_date" class="form-select" value="<?php echo date('Y-m-d'); ?>">
                        
                        <button type="submit" name="add_employee" class="btn-add">Add Employee</button>
                    </form>
                </div>

                <div class="admin-card">
                    <h3>Staff List</h3>
                    <table class="table-list">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Designation</th>
                                <th>Salary</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($emp['designation']); ?></td>
                                <td>Rs. <?php echo number_format($emp['salary'], 2); ?></td>
                                <td><?php echo htmlspecialchars($emp['phone']); ?></td>
                                <td><span class="badge badge-active"><?php echo $emp['status']; ?></span></td>
                                <td>
                                    <a href="?delete=<?php echo $emp['id']; ?>" style="color: var(--red);" onclick="return confirm('Remove this employee?')"><i class="fas fa-trash"></i></a>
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
