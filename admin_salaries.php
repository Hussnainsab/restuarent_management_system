<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';
$selected_month = $_GET['month'] ?? date('F');
$selected_year = $_GET['year'] ?? date('Y');
$selected_period = "$selected_month $selected_year";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_salary'])) {
    $employee_id = $_POST['employee_id'];
    $amount = $_POST['amount'];
    $month_year = $_POST['month_year'];
    $date = date('Y-m-d');
    
    // Check if already paid for this month/year
    $check = $pdo->prepare("SELECT id FROM employee_salaries WHERE employee_id = ? AND month_year = ?");
    $check->execute([$employee_id, $month_year]);
    
    if ($check->fetch()) {
        $message = "Error: Salary already paid for $month_year to this employee!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Record in Salaries Table
            $stmt = $pdo->prepare("INSERT INTO employee_salaries (employee_id, amount, payment_date, month_year) VALUES (?, ?, ?, ?)");
            $stmt->execute([$employee_id, $amount, $date, $month_year]);
            
            // 2. Fetch Employee Name
            $emp_stmt = $pdo->prepare("SELECT full_name FROM employees WHERE id = ?");
            $emp_stmt->execute([$employee_id]);
            $emp_name = $emp_stmt->fetchColumn();
            
            // 3. Record Expense
            $exp_stmt = $pdo->prepare("INSERT INTO expenses (description, category, amount, expense_date) VALUES (?, 'Salary', ?, ?)");
            $exp_stmt->execute(["Salary Paid: $emp_name ($month_year)", $amount, $date]);
            
            $pdo->commit();
            $message = "Salary paid successfully!";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Fetch Unpaid Employees for selected period
$unpaid_stmt = $pdo->prepare("SELECT * FROM employees WHERE status = 'active' AND id NOT IN (SELECT employee_id FROM employee_salaries WHERE month_year = ?)");
$unpaid_stmt->execute([$selected_period]);
$unpaid_employees = $unpaid_stmt->fetchAll();

// Fetch Paid Employees for selected period
$paid_stmt = $pdo->prepare("SELECT s.*, e.full_name, e.salary as base_salary FROM employee_salaries s JOIN employees e ON s.employee_id = e.id WHERE s.month_year = ? ORDER BY s.payment_date DESC");
$paid_stmt->execute([$selected_period]);
$paid_salaries = $paid_stmt->fetchAll();

// Fetch all for the payout history
$all_salaries = $pdo->query("SELECT s.*, e.full_name FROM employee_salaries s JOIN employees e ON s.employee_id = e.id ORDER BY s.id DESC LIMIT 50")->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Management | RMS HRM</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-card { background: rgba(37, 40, 54, 0.8); border-radius: 20px; padding: 30px; margin-bottom: 30px; border: 1px solid var(--border-color); }
        .table-list { width: 100%; border-collapse: collapse; }
        .table-list th, .table-list td { text-align: left; padding: 12px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .form-select { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 10px; color: #fff; margin-bottom: 15px; outline: none; }
        .btn-pay { background: var(--accent); color: #fff; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; width: 100%; font-weight: 600; }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Salary Disburse</h1>
                <form method="GET" style="display: flex; gap: 10px; align-items: center;" class="no-print">
                    <select name="month" class="form-select" style="margin:0; width: 150px;">
                        <?php
                        $months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                        foreach ($months as $m) {
                            $sel = ($m == $selected_month) ? 'selected' : '';
                            echo "<option value='$m' $sel>$m</option>";
                        }
                        ?>
                    </select>
                    <select name="year" class="form-select" style="margin:0; width: 100px;">
                        <?php
                        for ($y = date('Y'); $y >= 2023; $y--) {
                            $sel = ($y == $selected_year) ? 'selected' : '';
                            echo "<option value='$y' $sel>$y</option>";
                        }
                        ?>
                    </select>
                    <button type="submit" class="btn-pay" style="width: auto; padding: 10px 20px;">Filter Period</button>
                </form>
            </header>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <!-- UNPAID SECTION -->
                <div class="admin-card">
                    <h3 style="color: var(--red); display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-clock"></i> Unpaid Staff (<?php echo $selected_period; ?>)
                    </h3>
                    <?php if ($message): ?>
                        <div style="padding: 10px; border-radius: 8px; background: rgba(212, 175, 55, 0.1); border: 1px solid var(--accent); color: var(--accent); margin-bottom: 20px;">
                            <?php echo $message; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($unpaid_employees)): ?>
                        <p style="text-align: center; padding: 20px; color: #666;">All active staff have been paid for this period.</p>
                    <?php else: ?>
                    <table class="table-list">
                        <thead>
                            <tr>
                                <th>Staff Name</th>
                                <th>Salary</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($unpaid_employees as $emp): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                                <td>Rs. <?php echo number_format($emp['salary'], 2); ?></td>
                                <td>
                                    <form method="POST" style="display: flex; gap: 5px;">
                                        <input type="hidden" name="employee_id" value="<?php echo $emp['id']; ?>">
                                        <input type="hidden" name="amount" value="<?php echo $emp['salary']; ?>">
                                        <input type="hidden" name="month_year" value="<?php echo $selected_period; ?>">
                                        <button type="submit" name="pay_salary" class="btn-pay" style="padding: 5px 10px; font-size: 12px; height: auto;">
                                            Disburse
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>

                <!-- PAID SECTION -->
                <div class="admin-card">
                    <h3 style="color: #2ecc71; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-check-circle"></i> Paid Staff (<?php echo $selected_period; ?>)
                    </h3>
                    <?php if (empty($paid_salaries)): ?>
                        <p style="text-align: center; padding: 20px; color: #666;">No payouts recorded for this period yet.</p>
                    <?php else: ?>
                    <table class="table-list">
                        <thead>
                            <tr>
                                <th>Staff Name</th>
                                <th>Paid Date</th>
                                <th>Amount</th>
                                <th>Ref</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($paid_salaries as $psal): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($psal['full_name']); ?></td>
                                <td><?php echo date('d M, Y', strtotime($psal['payment_date'])); ?></td>
                                <td style="color: var(--accent); font-weight: 600;">Rs. <?php echo number_format($psal['amount'], 2); ?></td>
                                <td><span style="font-size: 10px; opacity: 0.5;">#SAL-<?php echo $psal['id']; ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- GLOBAL HISTORY -->
            <div class="admin-card" style="margin-top: 30px;">
                <h3><i class="fas fa-history"></i> Global Payout History (Last 50)</h3>
                <table class="table-list">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Employee</th>
                            <th>For Month</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_salaries as $sal): ?>
                        <tr>
                            <td><?php echo $sal['payment_date']; ?></td>
                            <td><?php echo htmlspecialchars($sal['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($sal['month_year']); ?></td>
                            <td style="color: var(--accent); font-weight: 600;">Rs. <?php echo number_format($sal['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>
