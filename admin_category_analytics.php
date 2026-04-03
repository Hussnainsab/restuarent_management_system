<?php

include 'includes/auth_check.php';

include 'includes/db_connect.php';

include 'includes/settings_helper.php';



if ($_SESSION['role'] !== 'admin') {

    header('Location: index.php');

    exit();

}



$settings = get_settings($pdo);



// Define all Report Groups

$report_groups_info = [

    'FAST FOOD' => 'fas fa-hamburger',

    'PAKISTANI KITCHEN' => 'fas fa-bowl-food',

    'B.B.Q' => 'fas fa-fire',

    'TANDOOR' => 'fas fa-bread-slice',

    'COLD KITCHEN' => 'fas fa-ice-cream',

    'HOT KITCHEN' => 'fas fa-mug-hot',

    'DEALS' => 'fas fa-percent'

];



$active_group = $_GET['group'] ?? 'FAST FOOD';

if (!array_key_exists($active_group, $report_groups_info)) {

    $active_group = 'FAST FOOD';

}



function getSalesData($pdo, $active_group, $date_condition, $condition_params = []) {

    if ($active_group === 'DEALS') {

        $sql = "SELECT SUM(oi.total) as revenue, SUM(oi.quantity) as qty, COUNT(DISTINCT o.id) as orders

                FROM order_items oi

                JOIN orders o ON oi.order_id = o.id

                WHERE oi.item_type = 'deal' 

                AND o.status = 'completed'

                AND $date_condition";

        $params = $condition_params;

    } else {

        $sql = "SELECT SUM(oi.total) as revenue, SUM(oi.quantity) as qty, COUNT(DISTINCT o.id) as orders

                FROM order_items oi

                JOIN products p ON oi.product_id = p.id

                JOIN categories c ON p.category_id = c.id

                JOIN orders o ON oi.order_id = o.id

                WHERE c.report_group = ? 

                AND o.status = 'completed'

                AND $date_condition";

        $params = array_merge([$active_group], $condition_params);

    }

    

    $stmt = $pdo->prepare($sql);

    $stmt->execute($params);

    return $stmt->fetch(PDO::FETCH_ASSOC);

}



// 1. Daily (Today)

$today = getSalesData($pdo, $active_group, "DATE(o.created_at) = CURDATE()");



// 2. Previous Day

$yesterday = getSalesData($pdo, $active_group, "DATE(o.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");



// 3. Weekly (Last 7 Days)

$weekly = getSalesData($pdo, $active_group, "DATE(o.created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");



// 4. Monthly (Current Month)

$monthly = getSalesData($pdo, $active_group, "MONTH(o.created_at) = MONTH(CURDATE()) AND YEAR(o.created_at) = YEAR(CURDATE())");



// 5. Yearly (Current Year)

$yearly = getSalesData($pdo, $active_group, "YEAR(o.created_at) = YEAR(CURDATE())");



// 6. Custom Range / Default View (Now defaults to Today)

$start_date = $_GET['start_date'] ?? date('Y-m-d');

$end_date = $_GET['end_date'] ?? date('Y-m-d');

$custom = getSalesData($pdo, $active_group, "DATE(o.created_at) BETWEEN ? AND ?", [$start_date, $end_date]);



// All Items Sold in this category group for the SELECTED PERIOD

if ($active_group === 'DEALS') {

    $sold_items_stmt = $pdo->prepare("SELECT d.name, SUM(oi.quantity) as qty, SUM(oi.total) as revenue

                                    FROM order_items oi

                                    JOIN deals d ON oi.product_id = d.id

                                    JOIN orders o ON oi.order_id = o.id

                                    WHERE oi.item_type = 'deal'

                                    AND o.status = 'completed'

                                    AND DATE(o.created_at) BETWEEN ? AND ?

                                    GROUP BY d.id

                                    ORDER BY qty DESC");

    $sold_items_stmt->execute([$start_date, $end_date]);

} else {

    $sold_items_stmt = $pdo->prepare("SELECT p.name, SUM(oi.quantity) as qty, SUM(oi.total) as revenue

                                    FROM order_items oi

                                    JOIN products p ON oi.product_id = p.id

                                    JOIN categories c ON p.category_id = c.id

                                    JOIN orders o ON oi.order_id = o.id

                                    WHERE c.report_group = ?

                                    AND o.status = 'completed'

                                    AND DATE(o.created_at) BETWEEN ? AND ?

                                    GROUP BY p.id

                                    ORDER BY qty DESC");

    $sold_items_stmt->execute([$active_group, $start_date, $end_date]);

}

$sold_items = $sold_items_stmt->fetchAll();



?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Category Analytics | ALAM Café</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

        .analytics-tabs {

            display: flex;

            gap: 12px;

            margin-bottom: 30px;

            flex-wrap: wrap;

            background: rgba(255,255,255,0.03);

            padding: 10px;

            border-radius: 18px;

            border: 1px solid rgba(255,255,255,0.05);

        }

        .analytics-tab {

            padding: 12px 24px;

            border: none;

            background: transparent;

            color: #fff;

            border-radius: 12px;

            cursor: pointer;

            font-family: 'Outfit', sans-serif;

            font-weight: 600;

            font-size: 14px;

            transition: all 0.3s;

            display: flex;

            align-items: center;

            gap: 10px;

            border: 1px solid transparent;

        }

        .analytics-tab i { font-size: 1.2rem; opacity: 0.7; }

        .analytics-tab.active {

            background: var(--accent);

            color: var(--dark);

            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);

        }

        .analytics-tab:hover:not(.active) {

            background: rgba(255,255,255,0.05);

            border-color: rgba(212, 175, 55, 0.2);

        }



        .stats-grid {

            display: grid;

            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));

            gap: 15px;

            margin-bottom: 25px;

        }



        .main-grid {

            display: grid;

            grid-template-columns: 2fr 1fr;

            gap: 30px;

        }



        @media (max-width: 1024px) {

            .main-grid {

                grid-template-columns: 1fr;

            }

            .filter-side {

                order: -1; /* Move filters to top on mobile */

            }

        }



        @media (max-width: 768px) {

            .main-content { padding: 15px; }

            .top-bar { flex-direction: column; align-items: flex-start; gap: 15px; }

            .stats-grid { grid-template-columns: 1fr 1fr; }

            .stat-card-ultra { padding: 15px; }

            .stat-card-ultra .value { font-size: 20px; }

            .analytics-tab { padding: 10px 15px; font-size: 12px; flex: 1; min-width: 120px; justify-content: center; }

            .report-section { padding: 15px; }

        }



        @media (max-width: 480px) {

            .stats-grid { grid-template-columns: 1fr; }

            .analytics-tabs { gap: 8px; padding: 5px; }

            .section-title { font-size: 1rem; }

        }



        .stat-card-ultra {

            background: rgba(37, 40, 54, 0.6);

            padding: 25px;

            border-radius: 24px;

            border: 1px solid rgba(255, 255, 255, 0.05);

            backdrop-filter: blur(10px);

            position: relative;

            overflow: hidden;

            transition: transform 0.3s;

        }

        .stat-card-ultra:hover { transform: translateY(-5px); }

        .stat-card-ultra::before {

            content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%;

            background: radial-gradient(circle, rgba(212, 175, 55, 0.05) 0%, transparent 70%);

            z-index: 0;

        }

        .stat-card-ultra * { position: relative; z-index: 1; }

        .stat-card-ultra .label { font-size: 12px; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; display: block; }

        .stat-card-ultra .value { font-size: 26px; font-weight: 700; color: #fff; margin-bottom: 8px; }

        .stat-card-ultra .sub-info { font-size: 13px; color: var(--accent); display: flex; align-items: center; gap: 5px; }



        .report-section {

            background: rgba(37, 40, 54, 0.6);

            border-radius: 24px;

            border: 1px solid rgba(255,255,255,0.05);

            padding: 30px;

            margin-bottom: 30px;

        }

        .section-title { font-size: 1.2rem; color: #fff; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; }

        .section-title i { color: var(--accent); }



        .top-items-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }

        .top-items-table th { text-align: left; padding: 12px; color: #666; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }

        .top-items-table td { padding: 15px; background: rgba(255,255,255,0.02); border-top: 1px solid rgba(255,255,255,0.03); border-bottom: 1px solid rgba(255,255,255,0.03); }

        .top-items-table tr td:first-child { border-left: 1px solid rgba(255,255,255,0.03); border-radius: 14px 0 0 14px; }

        .top-items-table tr td:last-child { border-right: 1px solid rgba(255,255,255,0.03); border-radius: 0 14px 14px 0; }

        

        .progress-bar { height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; margin-top: 8px; }

        .progress-fill { height: 100%; background: var(--accent); border-radius: 10px; }



        .filter-pro { 

            background: rgba(45, 48, 62, 0.4); 

            padding: 15px; 

            border-radius: 20px; 

            border: 1px solid rgba(255,255,255,0.05); 

            display: flex; 

            gap: 15px; 

            align-items: flex-end; 

            margin-bottom: 30px;

            backdrop-filter: blur(10px);

        }

        .filter-group { flex: 1; display: flex; flex-direction: column; gap: 6px; }

        .filter-group label { font-size: 10px; color: var(--accent); text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }

        .filter-group input { 

            background: rgba(0,0,0,0.3); 

            border: 1px solid rgba(255,255,255,0.1); 

            color: #fff; 

            padding: 12px; 

            border-radius: 12px; 

            outline: none; 

            font-size: 13px;

            transition: all 0.3s;

        }

        .filter-group input:focus { border-color: var(--accent); background: rgba(0,0,0,0.5); }

        

        @media (max-width: 768px) {

            .filter-pro {

                padding: 12px;

                gap: 10px;

            }

            .filter-group input {

                padding: 10px;

                font-size: 12px;

            }

            .search-submit-btn {

                width: 42px !important;

                height: 42px !important;

            }

        }



        @media (max-width: 768px) {

            .filter-pro { 

                flex-direction: row; /* Keep them in a row on mobile since it's just 2 dates + btn */

                align-items: flex-end;

            }

        }

    </style>

</head>

<body>

    <div class="app-container">

        <?php include 'includes/sidebar.php'; ?>



        <main class="main-content">

            <header class="top-bar" style="justify-content: space-between;">

                <div>

                    <h1>Category Analytics</h1>

                    <p style="color: #888; margin-top: 5px;">Performance breakdown by menu categories</p>

                </div>

                <div class="current-period" style="background: rgba(212, 175, 55, 0.1); padding: 8px 15px; border-radius: 10px; border: 1px solid var(--accent); font-size: 13px; color: var(--accent);">

                    <i class="far fa-calendar-alt"></i> Today: <?php echo date('d M, Y'); ?>

                </div>

            </header>



            <!-- Category Tabs -->

            <div class="analytics-tabs">

                <?php 

                foreach ($report_groups_info as $group_name => $icon): ?>

                    <button class="analytics-tab <?php echo $active_group == $group_name ? 'active' : ''; ?>" 

                            onclick="window.location.href='admin_category_analytics.php?group=<?php echo urlencode($group_name); ?>'">

                        <i class="<?php echo $icon; ?>"></i>

                        <span><?php echo $group_name; ?></span>

                    </button>

                <?php endforeach; ?>

            </div>



            <!-- Stats Grid -->

            <div class="stats-grid">

                <div class="stat-card-ultra">

                    <span class="label">Today's Sale</span>

                    <div class="value">Rs. <?php echo number_format($today['revenue'] ?: 0, 0); ?></div>

                    <div class="sub-info"><i class="fas fa-shopping-basket"></i> <?php echo $today['qty'] ?: 0; ?> Units Sold</div>

                </div>

                <div class="stat-card-ultra">

                    <span class="label">Yesterday</span>

                    <div class="value">Rs. <?php echo number_format($yesterday['revenue'] ?: 0, 0); ?></div>

                    <?php 

                        $diff = ($today['revenue'] - $yesterday['revenue']);

                        $class = $diff >= 0 ? 'color: #27ae60;' : 'color: #ea7c69;';

                    ?>

                    <div class="sub-info" style="<?php echo $class; ?>">

                        <i class="fas fa-caret-<?php echo $diff >= 0 ? 'up' : 'down'; ?>"></i> 

                        <?php echo $yesterday['revenue'] > 0 ? round(($diff / $yesterday['revenue']) * 100, 1) . '%' : 'N/A'; ?> vs yesterday

                    </div>

                </div>

                <div class="stat-card-ultra">

                    <span class="label">Weekly (7D)</span>

                    <div class="value">Rs. <?php echo number_format($weekly['revenue'] ?: 0, 0); ?></div>

                    <div class="sub-info"><?php echo $weekly['orders'] ?: 0; ?> Total Bills</div>

                </div>

                <div class="stat-card-ultra">

                    <span class="label">Monthly Revenue</span>

                    <div class="value">Rs. <?php echo number_format($monthly['revenue'] ?: 0, 0); ?></div>

                    <div class="sub-info">Avg: Rs. <?php echo $monthly['orders'] > 0 ? number_format($monthly['revenue'] / $monthly['orders'], 0) : '0'; ?> / bill</div>

                </div>

            </div>



            <div class="main-grid">

                <!-- Main Report -->

                <div class="report-side">

                    <!-- Custom Range Report -->

                    <div class="report-section">

                        <div class="section-title">

                            <i class="fas fa-calendar-check"></i> 

                            Custom Range Report: <?php echo date('d M', strtotime($start_date)); ?> - <?php echo date('d M', strtotime($end_date)); ?>

                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 15px;">

                            <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 16px;">

                                <div style="font-size: 10px; color: #666; margin-bottom: 5px;">REVENUE</div>

                                <div style="font-size: 18px; font-weight: 700;">Rs. <?php echo number_format($custom['revenue'] ?: 0, 0); ?></div>

                            </div>

                            <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 16px;">

                                <div style="font-size: 10px; color: #666; margin-bottom: 5px;">QUANTITY</div>

                                <div style="font-size: 18px; font-weight: 700;"><?php echo $custom['qty'] ?: 0; ?> Items</div>

                            </div>

                            <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 16px;">

                                <div style="font-size: 10px; color: #666; margin-bottom: 5px;">TOTAL BILLS</div>

                                <div style="font-size: 18px; font-weight: 700;"><?php echo $custom['orders'] ?: 0; ?></div>

                            </div>

                        </div>

                    </div>



                    <!-- Items Sold Detail -->

                    <div class="report-section">

                        <div class="section-title">

                            <i class="fas fa-list-ul"></i> 

                            Items Sold: <?php echo $active_group; ?> 

                            <small style="font-size: 0.7em; color: var(--accent);">(<?php echo ($start_date == $end_date) ? "Today" : "Selected Range"; ?>)</small>

                        </div>

                        <table class="top-items-table">

                            <thead>

                                <tr>

                                    <th>Item Name</th>

                                    <th>Quantity</th>

                                    <th style="text-align: right;">Total Sale</th>

                                </tr>

                            </thead>

                            <tbody>

                                <?php if(empty($sold_items)): ?>

                                    <tr><td colspan="3" style="text-align:center; opacity:0.5; padding: 40px;">No items sold in this category for the selected period.</td></tr>

                                <?php endif; ?>

                                <?php 

                                $max_qty = !empty($sold_items) ? $sold_items[0]['qty'] : 1;

                                foreach($sold_items as $item): 

                                    $progress = ($item['qty'] / $max_qty) * 100;

                                ?>

                                <tr>

                                    <td>

                                        <div style="font-weight: 600; font-size: 14px;"><?php echo htmlspecialchars($item['name']); ?></div>

                                        <div class="progress-bar">

                                            <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>

                                        </div>

                                    </td>

                                    <td style="font-weight: 700; color: #fff;"><?php echo $item['qty']; ?></td>

                                    <td style="text-align: right; font-weight: 700; color: var(--accent);">Rs. <?php echo number_format($item['revenue'], 0); ?></td>

                                </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>



                <!-- Filters & Mini Stats -->

                <div class="filter-side">

                    <!-- Filters -->

                    <form method="GET" class="filter-pro">

                        <input type="hidden" name="group" value="<?php echo $active_group; ?>">

                        <div class="filter-group">

                            <label>From</label>

                            <input type="date" name="start_date" value="<?php echo $start_date; ?>">

                        </div>

                        <div class="filter-group">

                            <label>To</label>

                            <input type="date" name="end_date" value="<?php echo $end_date; ?>">

                        </div>

                        <button type="submit" class="pay-btn search-submit-btn" style="width: 45px; height: 45px; margin: 0; padding: 0;"><i class="fas fa-search"></i></button>

                    </form>



                    <!-- Yearly Review -->

                    <div class="stat-card-ultra" style="background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(0,0,0,0) 100%);">

                        <span class="label">Annual Summary (<?php echo date('Y'); ?>)</span>

                        <div class="value" style="color: var(--accent);">Rs. <?php echo number_format($yearly['revenue'] ?: 0, 0); ?></div>

                        <p style="font-size: 11px; color: #888; margin-top: 10px;">

                            This category group accounts for approximately 

                            <strong><?php 

                                $total_yr = $pdo->query("SELECT SUM(grand_total) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND status='completed'")->fetchColumn();

                                echo $total_yr > 0 ? round(($yearly['revenue'] / $total_yr) * 100, 1) : 0;

                            ?>%</strong> 

                            of total annual revenue.

                        </p>

                    </div>



                    <div class="report-section" style="margin-top: 25px;">

                        <div class="section-title"><i class="fas fa-info-circle"></i> Quick Tips</div>

                        <p style="font-size: 13px; color: #abb1c1; line-height: 1.6;">

                            Monitor these stats daily to understand customer trends. 

                            If <strong><?php echo $active_group; ?></strong> sales are dropping compared to yesterday, consider running a deal.

                        </p>

                    </div>

                </div>

            </div>



        </main>

    </div>

</body>

</html>

