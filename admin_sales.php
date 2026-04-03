<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'staff') {
    header('Location: index.php');
    exit();
}

// Filtering Logic
$filter_type = $_GET['filter_type'] ?? 'daily';
$start_date = $_GET['start_date'] ?? date('Y-m-d');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$selected_month = $_GET['month'] ?? date('m');
$selected_year = $_GET['year'] ?? date('Y');

$where_clause = "WHERE o.status = 'completed'";
$params = [];

if ($filter_type == 'daily') {
    $where_clause .= " AND DATE(o.created_at) = ?";
    $params[] = $start_date;
} elseif ($filter_type == 'monthly') {
    $where_clause .= " AND MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?";
    $params[] = $selected_month;
    $params[] = $selected_year;
} elseif ($filter_type == 'yearly') {
    $where_clause .= " AND YEAR(o.created_at) = ?";
    $params[] = $selected_year;
} elseif ($filter_type == 'custom') {
    $where_clause .= " AND DATE(o.created_at) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}


// Fetch Totals by Type for the selected period
$stat_stmt = $pdo->prepare("SELECT 
    o.order_type, 
    SUM(o.grand_total) as total, 
    SUM(o.tax) as total_tax,
    COUNT(*) as count 
    FROM orders o
    $where_clause 
    GROUP BY o.order_type");

$stat_stmt->execute($params);
$stats = $stat_stmt->fetchAll(PDO::FETCH_ASSOC);

$totals = ['Dine In' => 0, 'Takeaway' => 0, 'Delivery' => 0];
$counts = ['Dine In' => 0, 'Takeaway' => 0, 'Delivery' => 0];
$service_charges_total = 0;
foreach($stats as $s) {
    if(isset($totals[$s['order_type']])) {
        $totals[$s['order_type']] = $s['total'];
        $counts[$s['order_type']] = $s['count'];
        $service_charges_total += $s['total_tax'];
    }
}

$report_total = array_sum($totals);

// Fetch all sales for display
$sales_stmt = $pdo->prepare("SELECT o.*, t.table_number FROM orders o LEFT JOIN restaurant_tables t ON o.table_id = t.id $where_clause ORDER BY o.id DESC");
$sales_stmt->execute($params);
$sales = $sales_stmt->fetchAll();

// Group sales by type for tabs
$grouped_sales = ['Dine In' => [], 'Takeaway' => [], 'Delivery' => []];
foreach($sales as $sale) {
    if(isset($grouped_sales[$sale['order_type']])) {
        $grouped_sales[$sale['order_type']][] = $sale;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management | ALAM Café</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .sales-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
            background: rgba(255,255,255,0.03);
            padding: 8px;
            border-radius: 12px;
            border: 1px solid rgba(212, 175, 55, 0.1);
        }
        .sale-tab {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            color: #fff;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Outfit', sans-serif;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .sale-tab i { font-size: 1.1rem; }
        .sale-tab.active {
            background: var(--accent);
            color: var(--dark);
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.2);
        }
        .sales-container { display: none; }
        .sales-container.active { display: block; }
        
        .stat-banner {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-box {
            background: var(--dark-secondary);
            padding: 20px;
            border-radius: 16px;
            border-left: 4px solid var(--accent);
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
        }
        .stat-box h4 { font-size: 0.8rem; color: #888; text-transform: uppercase; margin-bottom: 8px; }
        .stat-box .amount { font-size: 1.4rem; font-weight: 700; color: var(--accent); }
        .stat-box .count { font-size: 0.8rem; color: #666; margin-top: 5px; }

        .admin-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
        }
        .admin-table th {
            padding: 15px;
            text-align: left;
            color: #888;
            font-weight: 500;
            font-size: 0.85rem;
            text-transform: uppercase;
        }
        .admin-table tr td {
            background: rgba(255,255,255,0.03);
            padding: 15px;
            border-top: 1px solid rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        .admin-table tr td:first-child { border-left: 1px solid rgba(255,255,255,0.05); border-radius: 12px 0 0 12px; }
        .admin-table tr td:last-child { border-right: 1px solid rgba(255,255,255,0.05); border-radius: 0 12px 12px 0; }
        
        .badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .badge-dine { background: rgba(52, 152, 219, 0.1); color: #3498db; }
        .badge-take { background: rgba(155, 89, 182, 0.1); color: #9b59b2; }
        .badge-del { background: rgba(230, 126, 34, 0.1); color: #e67e22; }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <div>
                    <h1>Sales Management</h1>
                    <p style="color: #666; font-size: 0.9rem;">Monitor your transactions and filter reports</p>
                </div>
                <div class="stat-box" style="border: 1px solid var(--accent); background: rgba(212, 175, 55, 0.05);">
                    <h4>Total (Selected Period)</h4>
                    <div class="amount">Rs. <?php echo number_format($report_total, 2); ?></div>
                </div>
            </header>

            <!-- Filter Bar -->
            <section class="filter-section" style="background: var(--dark-secondary); padding: 20px; border-radius: 16px; margin-bottom: 25px; border: 1px solid rgba(255,255,255,0.05);">
                <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    <div class="form-group">
                        <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Filter Type</label>
                        <select name="filter_type" class="form-select" style="padding: 10px; min-width: 140px;" onchange="toggleFilterInputs(this.value)">
                            <option value="daily" <?php echo $filter_type == 'daily' ? 'selected' : ''; ?>>Daily</option>
                            <option value="monthly" <?php echo $filter_type == 'monthly' ? 'selected' : ''; ?>>Monthly</option>
                            <option value="yearly" <?php echo $filter_type == 'yearly' ? 'selected' : ''; ?>>Yearly</option>
                            <option value="custom" <?php echo $filter_type == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                        </select>
                    </div>

                    <div id="daily-input" class="filter-input-group" style="display: <?php echo $filter_type == 'daily' ? 'block' : 'none'; ?>;">
                        <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Date</label>
                        <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-select" style="padding: 8px;">
                    </div>

                    <div id="monthly-inputs" class="filter-input-group" style="display: <?php echo $filter_type == 'monthly' ? 'flex' : 'none'; ?>; gap: 10px;">
                        <div>
                            <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Month</label>
                            <select name="month" class="form-select" style="padding: 10px;">
                                <?php for($m=1; $m<=12; $m++): ?>
                                    <option value="<?php echo sprintf("%02d", $m); ?>" <?php echo $selected_month == $m ? 'selected' : ''; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Year</label>
                            <select name="year" class="form-select" style="padding: 10px;">
                                <?php for($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>

                    <div id="yearly-input" class="filter-input-group" style="display: <?php echo $filter_type == 'yearly' ? 'block' : 'none'; ?>;">
                        <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Year</label>
                        <select name="year" class="form-select" style="padding: 10px;">
                            <?php for($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $selected_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div id="custom-inputs" class="filter-input-group" style="display: <?php echo $filter_type == 'custom' ? 'flex' : 'none'; ?>; gap: 10px;">
                        <div>
                            <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">Start Date</label>
                            <input type="date" name="start_date" value="<?php echo $start_date; ?>" class="form-select" style="padding: 8px;">
                        </div>
                        <div>
                            <label style="font-size: 11px; color: #888; display: block; margin-bottom: 5px;">End Date</label>
                            <input type="date" name="end_date" value="<?php echo $end_date; ?>" class="form-select" style="padding: 8px;">
                        </div>
                    </div>

                    <button type="submit" class="pay-btn" style="width: auto; padding: 12px 25px; border-radius: 12px;">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                    <a href="admin_sales.php" class="pay-btn" style="width: auto; padding: 12px 25px; border-radius: 12px; background: rgba(255,255,255,0.05); text-decoration: none; color: #fff;">
                        Reset
                    </a>
                </form>
            </section>


            <div class="stat-banner">
                <div class="stat-box">
                    <h4>Dine In</h4>
                    <div class="amount">Rs. <?php echo number_format($totals['Dine In'], 2); ?></div>
                    <div class="count"><?php echo $counts['Dine In']; ?> Orders</div>
                </div>
                <div class="stat-box">
                    <h4>Takeaway</h4>
                    <div class="amount">Rs. <?php echo number_format($totals['Takeaway'], 2); ?></div>
                    <div class="count"><?php echo $counts['Takeaway']; ?> Orders</div>
                </div>
                <div class="stat-box">
                    <h4>Online/Delivery</h4>
                    <div class="amount">Rs. <?php echo number_format($totals['Delivery'], 2); ?></div>
                    <div class="count"><?php echo $counts['Delivery']; ?> Orders</div>
                </div>
                <div class="stat-box" style="border-left-color: #f1c40f;">
                    <h4>Service Charges</h4>
                    <div class="amount">Rs. <?php echo number_format($service_charges_total, 2); ?></div>
                    <div class="count">Total Service Amount</div>
                </div>
                <div class="stat-box" style="border-left-color: #2ecc71;">
                    <h4>Avg. Order</h4>
                    <div class="amount">Rs. <?php echo $report_total > 0 && array_sum($counts) > 0 ? number_format($report_total / array_sum($counts), 2) : '0'; ?></div>
                    <div class="count">Value per sale</div>
                </div>

            </div>

            <div class="sales-tabs">
                <button class="sale-tab active" onclick="switchTab('all')"><i class="fas fa-list"></i> <span>All Sales</span></button>
                <button class="sale-tab" onclick="switchTab('dine')"><i class="fas fa-utensils"></i> <span>Dine In</span></button>
                <button class="sale-tab" onclick="switchTab('takeaway')"><i class="fas fa-bag-shopping"></i> <span>Takeaway</span></button>
                <button class="sale-tab" onclick="switchTab('delivery')"><i class="fas fa-truck"></i> <span>Delivery</span></button>
            </div>

            <div id="all" class="sales-container active">
                <?php renderSalesTable($sales); ?>
            </div>
            <div id="dine" class="sales-container">
                <?php renderSalesTable($grouped_sales['Dine In']); ?>
            </div>
            <div id="takeaway" class="sales-container">
                <?php renderSalesTable($grouped_sales['Takeaway']); ?>
            </div>
            <div id="delivery" class="sales-container">
                <?php renderSalesTable($grouped_sales['Delivery']); ?>
            </div>

        </main>
    </div>

    <script>
        function switchTab(tabId) {
            document.querySelectorAll('.sale-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.sales-container').forEach(c => c.classList.remove('active'));
            
            event.currentTarget.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        function toggleFilterInputs(val) {
            document.querySelectorAll('.filter-input-group').forEach(el => el.style.display = 'none');
            if(val == 'daily') document.getElementById('daily-input').style.display = 'block';
            if(val == 'monthly') document.getElementById('monthly-inputs').style.display = 'flex';
            if(val == 'yearly') document.getElementById('yearly-input').style.display = 'block';
            if(val == 'custom') document.getElementById('custom-inputs').style.display = 'flex';
        }
    </script>

</body>
</html>

<?php
function renderSalesTable($sales_list) {
    if (empty($sales_list)) {
        echo '<div style="text-align: center; padding: 50px; color: #666;">No sales found for this category.</div>';
        return;
    }
    ?>
    <table class="admin-table">
        <thead>
            <tr>
                <th>Order #</th>
                <th>Time</th>
                <th>Type</th>
                <th>Table/Customer</th>
                <th>Method</th>
                <th>Discount</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sales_list as $sale): 
                $badgeClass = 'badge-dine';
                if($sale['order_type'] == 'Takeaway') $badgeClass = 'badge-take';
                if($sale['order_type'] == 'Delivery') $badgeClass = 'badge-del';
            ?>
            <tr>
                <td style="font-weight: bold; color: var(--accent);">#<?php echo $sale['order_number']; ?></td>
                <td>
                    <div style="font-size: 0.9rem; font-weight: 500;"><?php echo date('d M, Y', strtotime($sale['created_at'])); ?></div>
                    <div style="font-size: 0.75rem; color: #666;"><?php echo date('h:i A', strtotime($sale['created_at'])); ?></div>
                </td>

                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $sale['order_type']; ?></span></td>
                <td>
                    <div style="font-weight: 500;">
                        <?php echo ($sale['order_type'] == 'Dine In') ? 'Table '.$sale['table_number'] : htmlspecialchars($sale['customer_name']); ?>
                    </div>
                    <?php if($sale['customer_phone']): ?>
                        <div style="font-size: 0.75rem; color: #666;"><?php echo $sale['customer_phone']; ?></div>
                    <?php endif; ?>
                </td>
                <td><i class="fas fa-<?php echo ($sale['payment_method'] == 'Cash') ? 'money-bill-wave' : 'credit-card'; ?>" style="margin-right: 5px; opacity: 0.5;"></i> <?php echo $sale['payment_method']; ?></td>
                <td style="color: var(--gold);">Rs. <?php echo number_format($sale['discount'] ?? 0, 2); ?></td>
                <td style="font-weight: 700; color: #fff;">Rs. <?php echo number_format($sale['grand_total'], 2); ?></td>
                <td>
                    <a href="print_receipt.php?order_id=<?php echo $sale['id']; ?>" target="_blank" class="pay-btn" style="padding: 6px 12px; font-size: 0.8rem; width: auto; border-radius: 6px;">
                        <i class="fas fa-print"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}
?>
