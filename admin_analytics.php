<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';
include 'includes/settings_helper.php';

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'staff') {
    header('Location: index.php');
    exit();
}

$settings = get_settings($pdo);

// Date Filtering Logic
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// 1. Payment Summary (Filtered)
$stmt = $pdo->prepare("SELECT payment_method, SUM(grand_total) as total FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY payment_method");
$stmt->execute([$start_date, $end_date]);
$payment_summary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// 2. Total Sales, KPI (Filtered)
$stmt = $pdo->prepare("SELECT COUNT(*) as total_orders, SUM(grand_total) as revenue FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed'"); // Only completed orders for finance
$stmt->execute([$start_date, $end_date]);
$sales_data = $stmt->fetch();
$total_sales = $sales_data['revenue'] ?: 0;
$total_orders = $sales_data['total_orders'] ?: 0;

// 2b. General Expenses
$stmt = $pdo->prepare("SELECT SUM(amount) FROM expenses WHERE expense_date BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$gen_expenses = $stmt->fetchColumn() ?: 0;

// 2c. Salary Expenses
$stmt = $pdo->prepare("SELECT SUM(amount) FROM employee_salaries WHERE payment_date BETWEEN ? AND ?");
$stmt->execute([$start_date, $end_date]);
$salary_expenses = $stmt->fetchColumn() ?: 0;

$total_expenses = $gen_expenses + $salary_expenses;

// 3. Average Order Value
$avg_order_value = $total_orders > 0 ? ($total_sales / $total_orders) : 0;

// 4. Daily Sales for Graph
$stmt = $pdo->prepare("SELECT DATE(created_at) as date, SUM(grand_total) as total FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed' GROUP BY DATE(created_at) ORDER BY date ASC");
$stmt->execute([$start_date, $end_date]);
$daily_graph_data = $stmt->fetchAll();

// 5. Category wise sales
$stmt = $pdo->prepare("SELECT c.name as cat_name, SUM(oi.total) as total_revenue 
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.id 
                        JOIN categories c ON p.category_id = c.id
                        JOIN orders o ON oi.order_id = o.id
                        WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status='completed'
                        GROUP BY c.id 
                        ORDER BY total_revenue DESC");
$stmt->execute([$start_date, $end_date]);
$category_sales = $stmt->fetchAll();

// 6. Order Type Analysis
$stmt = $pdo->prepare("SELECT order_type, COUNT(*) as count, SUM(grand_total) as total FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed' GROUP BY order_type");
$stmt->execute([$start_date, $end_date]);
$order_type_stats = $stmt->fetchAll();

// 7. Top Selling Products
$stmt = $pdo->prepare("SELECT p.name, SUM(oi.quantity) as total_qty 
                        FROM order_items oi 
                        JOIN products p ON oi.product_id = p.id 
                        JOIN orders o ON oi.order_id = o.id
                        WHERE DATE(o.created_at) BETWEEN ? AND ? AND o.status='completed'
                        GROUP BY oi.product_id 
                        ORDER BY total_qty DESC LIMIT 5");
$stmt->execute([$start_date, $end_date]);
$top_products = $stmt->fetchAll();

// 6. Order Type Analysis
$stmt = $pdo->prepare("SELECT order_type, COUNT(*) as count, SUM(grand_total) as total FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status='completed' GROUP BY order_type");
$stmt->execute([$start_date, $end_date]);
$order_type_stats = $stmt->fetchAll();

// 8. Detailed Expenses
$stmt = $pdo->prepare("SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC");
$stmt->execute([$start_date, $end_date]);
$detailed_expenses = $stmt->fetchAll();

// 9. Detailed Salaries
$stmt = $pdo->prepare("SELECT es.*, e.full_name, e.designation 
                        FROM employee_salaries es 
                        JOIN employees e ON es.employee_id = e.id 
                        WHERE es.payment_date BETWEEN ? AND ? 
                        ORDER BY es.payment_date DESC");
$stmt->execute([$start_date, $end_date]);
$detailed_salaries = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Report | ALAM Café</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.1/package/dist/xlsx.full.min.js"></script>
    <style>
        :root {
            --card-glass: rgba(37, 40, 54, 0.6);
            --border-glass: rgba(255, 255, 255, 0.05);
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 25px;
            margin-top: 25px;
        }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card-pro {
            background: var(--card-glass);
            padding: 20px;
            border-radius: 18px;
            border: 1px solid var(--border-glass);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s;
        }
        .stat-card-pro:hover { transform: translateY(-5px); }
        .stat-card-pro::after {
            content: ''; position: absolute; top: 0; left: 0; width: 4px; height: 100%;
            background: var(--accent);
        }
        .stat-card-pro .label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
        .stat-card-pro .value { font-size: 20px; font-weight: 700; color: #fff; }
        .stat-card-pro i { opacity: 0.5; }

        .pro-box { 
            background: var(--card-glass); 
            border-radius: 20px; 
            border: 1px solid var(--border-glass); 
            padding: 25px; 
            margin-bottom: 25px;
        }
        .box-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-glass); padding-bottom: 15px; }
        .box-header h3 { font-size: 1.1rem; color: #fff; display: flex; align-items: center; gap: 10px; }

        .chart-container-pro { position: relative; width: 100%; height: 260px; }
        
        .filter-bar-pro {
            background: var(--card-glass);
            padding: 15px 25px;
            border-radius: 16px;
            border: 1px solid var(--border-glass);
            display: flex; gap: 20px; align-items: center;
            margin-bottom: 25px;
        }
        .filter-pro-group { display: flex; align-items: center; gap: 10px; }
        .filter-pro-group label { font-size: 12px; color: var(--text-muted); }
        .filter-pro-group input { 
            background: rgba(0,0,0,0.2); border: 1px solid var(--border-glass); 
            color: #fff; padding: 8px 12px; border-radius: 10px; font-size: 13px; 
        }
        .btn-action-pro {
            padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer; border: none; font-size: 14px;
            display: flex; align-items: center; gap: 8px; transition: 0.3s;
        }
        .btn-filter-pro { background: var(--accent); color: var(--dark); }
        .btn-excel-pro { background: #27ae60; color: #fff; margin-left: auto; }
        
        /* Table Styles */
        .admin-table-pro { width: 100%; border-collapse: collapse; }
        .admin-table-pro th { text-align: left; font-size: 11px; text-transform: uppercase; color: var(--text-muted); padding: 12px; border-bottom: 1px solid var(--border-glass); }
        .admin-table-pro td { padding: 12px; font-size: 13px; color: rgba(255,255,255,0.8); border-bottom: 1px solid rgba(255,255,255,0.02); }
        .admin-table-pro tr:last-child td { border: none; }
        
        .badge-type { padding: 4px 8px; border-radius: 6px; font-size: 10px; background: rgba(255,255,255,0.05); }

        /* Style for calendar icon in date input */
        input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }

@media (max-width: 768px) {

    body {
        overflow-x: hidden;
    }

    .dashboard-grid {
        grid-template-columns: 1fr;
    }

    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }

    .stat-card-pro {
        padding: 14px;
    }

    .top-bar {
        flex-direction: column;
        align-items: flex-start !important;
    }

    form.no-print {
        width: 100%;
        flex-wrap: wrap;
    }

    .chart-container-pro {
        height: 220px;
        overflow: hidden;
    }
}

    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar" style="display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <a href="index.php" class="nav-item" style="background: rgba(255,255,255,0.05); padding: 10px; border-radius: 10px; color: #fff; border: 1px solid rgba(255,255,255,0.1);"><i class="fas fa-arrow-left"></i></a>
                    <h1>Executive Analytics</h1>
                </div>
                
                <form class="no-print" method="GET" style="display: flex; gap: 15px; align-items: center;">
                    <div class="filter-pro-group">
                        <label>From</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>">
                    </div>
                    <div class="filter-pro-group">
                        <label>To</label>
                        <input type="date" name="end_date" value="<?php echo $end_date; ?>">
                    </div>
                    <button type="submit" class="btn-action-pro btn-filter-pro">Analyze</button>
                </form>
            </header>

            <div id="print-area">
                <!-- Pro Stats Row -->
                <div class="stats-row">
                    <div class="stat-card-pro" style="--accent: #00d1b2;">
                        <span class="label"><i class="fas fa-coins"></i> Total Revenue</span>
                        <div class="value">Rs. <?php echo number_format($total_sales, 0); ?></div>
                    </div>
                    <div class="stat-card-pro" style="--accent: #ea7c69;">
                        <span class="label"><i class="fas fa-wallet"></i> Gen. Expenses</span>
                        <div class="value">Rs. <?php echo number_format($gen_expenses, 0); ?></div>
                    </div>
                    <div class="stat-card-pro" style="--accent: #4a90e2;">
                        <span class="label"><i class="fas fa-user-tie"></i> Salaries</span>
                        <div class="value">Rs. <?php echo number_format($salary_expenses, 0); ?></div>
                    </div>
                    <div class="stat-card-pro" style="--accent: #ffcc33;">
                        <span class="label"><i class="fas fa-receipt"></i> Orders</span>
                        <div class="value"><?php echo $total_orders; ?> <small style="font-size: 10px; font-weight: 400; opacity: 0.7;">Bills</small></div>
                    </div>
                    <div class="stat-card-pro" style="--accent: #00d1b2; background: linear-gradient(135deg, rgba(0, 209, 178, 0.1) 0%, rgba(0,0,0,0) 100%);">
                        <span class="label"><i class="fas fa-piggy-bank"></i> Net Profit</span>
                        <div class="value" style="color: #00d1b2;">Rs. <?php echo number_format($total_sales - $total_expenses, 0); ?></div>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <!-- Left Side: Content & Tables -->
                    <div class="content-side">
                        <!-- Salaries Table -->
                        <div class="pro-box">
                            <div class="box-header">
                                <h3><i class="fas fa-id-badge" style="color: #4a90e2;"></i> Salaries Disbursement</h3>
                                <span class="badge-type">Total: Rs. <?php echo number_format($salary_expenses, 0); ?></span>
                            </div>
                            <table class="admin-table-pro" id="salaries-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Employee</th>
                                        <th>Designation</th>
                                        <th style="text-align: right;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach(array_slice($detailed_salaries, 0, 8) as $sal): ?>
                                    <tr>
                                        <td><?php echo date('d M', strtotime($sal['payment_date'])); ?></td>
                                        <td style="color: #fff;"><?php echo htmlspecialchars($sal['full_name']); ?></td>
                                        <td><?php echo $sal['designation']; ?></td>
                                        <td style="text-align: right; font-weight: 600; color: #4a90e2;">Rs. <?php echo number_format($sal['amount'], 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Expenses Table -->
                        <div class="pro-box">
                            <div class="box-header">
                                <h3><i class="fas fa-receipt" style="color: #ea7c69;"></i> General Expenses</h3>
                                <span class="badge-type">Rows: <?php echo count($detailed_expenses); ?></span>
                            </div>
                            <table class="admin-table-pro" id="expenses-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Description</th>
                                        <th style="text-align: right;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($detailed_expenses)) echo '<tr><td colspan="3" style="text-align:center; padding: 20px; opacity:0.5;">No records for this period</td></tr>'; ?>
                                    <?php foreach(array_slice($detailed_expenses, 0, 5) as $exp): ?>
                                    <tr>
                                        <td><?php echo date('d M', strtotime($exp['expense_date'])); ?></td>
                                        <td style="color: #fff;"><?php echo htmlspecialchars($exp['description']); ?></td>
                                        <td style="text-align: right; font-weight: 600; color: #ea7c69;">Rs. <?php echo number_format($exp['amount'], 0); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <!-- Top Products -->
                            <div class="pro-box" style="margin-bottom: 0;">
                                <div class="box-header">
                                    <h3><i class="fas fa-crown" style="color: #ffcc33;"></i> Top Dishes</h3>
                                </div>
                                <table class="admin-table-pro">
                                    <thead>
                                        <tr>
                                            <th>Dish</th>
                                            <th style="text-align: right;">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(empty($top_products)) echo '<tr><td colspan="2" style="text-align:center; opacity:0.5;">No data</td></tr>'; ?>
                                        <?php foreach($top_products as $tp): ?>
                                        <tr>
                                            <td style="color: #fff; font-size: 12px;"><?php echo htmlspecialchars($tp['name']); ?></td>
                                            <td style="text-align: right; font-weight: 600; color: var(--accent);"><?php echo $tp['total_qty']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Order Type Breakdown -->
                            <div class="pro-box" style="margin-bottom: 0;">
                                <div class="box-header">
                                    <h3><i class="fas fa-chart-pie" style="color: #9b59b2;"></i> Order Mix</h3>
                                </div>
                                <table class="admin-table-pro">
                                    <thead>
                                        <tr>
                                            <th>Source</th>
                                            <th style="text-align: right;">Bills</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($order_type_stats as $os): ?>
                                        <tr>
                                            <td style="color: #fff; font-size: 12px;"><?php echo $os['order_type']; ?></td>
                                            <td style="text-align: right; font-weight: 600; color: #9b59b2;"><?php echo $os['count']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Right Side: Charts & Mini Stats -->
                    <div class="charts-side">
                        <div class="pro-box">
                            <div class="box-header">
                                <h3><i class="fas fa-credit-card"></i> Payment Sources</h3>
                            </div>
                            <div class="chart-container-pro">
                                <canvas id="paymentMethodChart"></canvas>
                            </div>
                        </div>

                        <div class="pro-box" style="margin-bottom: 0;">
                            <div class="box-header">
                                <h3><i class="fas fa-utensils"></i> Sales by Category</h3>
                            </div>
                            <div class="chart-container-pro" style="height: 350px;">
                                <canvas id="categoryChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Full-Width Chart -->
                <div class="pro-box" style="margin-top: 40px;">
                    <div class="box-header">
                        <h3><i class="fas fa-chart-line" style="color: #00d1b2;"></i> Revenue Trend Timeline</h3>
                    </div>
                    <div class="chart-container-pro" style="height: 350px;">
                        <canvas id="salesTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const colors = ['#00d1b2', '#ea7c69', '#ffcc33', '#4a90e2', '#9b59b2', '#e67e22'];
        const chartFont = { family: 'Outfit', size: 11, color: '#abb1c1' };

        // Trend Chart
        new Chart(document.getElementById('salesTrendChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($daily_graph_data, 'date')); ?>,
                datasets: [{
                    label: 'Daily Revenue',
                    data: <?php echo json_encode(array_column($daily_graph_data, 'total')); ?>,
                    borderColor: '#00d1b2',
                    backgroundColor: 'rgba(0, 209, 178, 0.05)',
                    fill: true, tension: 0.4, pointRadius: 5, pointBackgroundColor: '#00d1b2'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: {
                    y: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { color: '#888' } },
                    x: { grid: { display: false }, ticks: { color: '#888' } }
                },
                plugins: { legend: { display: false } }
            }
        });

        // Category Chart
        new Chart(document.getElementById('categoryChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($category_sales, 'cat_name')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($category_sales, 'total_revenue')); ?>,
                    backgroundColor: colors, borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: 'rgba(255,255,255,0.03)' }, ticks: { display: false } },
                    y: { grid: { display: false }, ticks: { color: '#abb1c1', font: { size: 10 } } }
                }
            }
        });

        // Payment Chart
        new Chart(document.getElementById('paymentMethodChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($payment_summary)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($payment_summary)); ?>,
                    backgroundColor: colors, borderWidth: 0
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: '#888', font: { size: 10 }, padding: 15 } }
                },
                cutout: '75%'
            }
        });

        function exportToExcel() {
            const wb = XLSX.utils.book_new();
            const summaryData = [
                ["ALAM Café - Financial Report", "Range: <?php echo $start_date; ?> to <?php echo $end_date; ?>"],
                [],
                ["Metric", "Value (Rs)"],
                ["Total Revenue", "<?php echo $total_sales; ?>"],
                ["General Expenses", "<?php echo $gen_expenses; ?>"],
                ["Salary Expenses", "<?php echo $salary_expenses; ?>"],
                ["Total Orders", "<?php echo $total_orders; ?>"],
                ["Net Profit", "<?php echo $total_sales - $total_expenses; ?>"]
            ];
            XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(summaryData), "Executive Summary");
            XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(document.getElementById('salaries-table')), "Employees Salaries");
            XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(document.getElementById('expenses-table')), "General Expenses");
            XLSX.writeFile(wb, "ALAM_Financial_Report.xlsx");
        }
    </script>
</body>
</html>
