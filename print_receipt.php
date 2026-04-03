<?php
session_start();
include 'includes/db_connect.php';
include 'includes/settings_helper.php';

if (!isset($_GET['order_id'])) {
    die("Order ID required.");
}

$order_id = $_GET['order_id'];
$type = $_GET['type'] ?? 'customer'; // 'customer' or 'kot'
$isPreview = isset($_GET['preview']);
$settings = get_settings($pdo);

// Fetch order details with waiter name and created_by user name
$stmt = $pdo->prepare("SELECT o.*, t.table_number, e.full_name as waiter_name, u.full_name as created_by_name 
                        FROM orders o 
                        LEFT JOIN restaurant_tables t ON o.table_id = t.id 
                        LEFT JOIN employees e ON o.staff_id = e.id
                        LEFT JOIN users u ON o.created_by = u.id
                        WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found.");
}

// Fetch items
$item_stmt = $pdo->prepare("SELECT oi.*, 
                            CASE 
                                WHEN oi.item_type = 'deal' THEN CONCAT(d.name, ' (', d.deal_size, ')')
                                ELSE p.name 
                            END as name
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id AND oi.item_type = 'product'
                            LEFT JOIN deals d ON oi.product_id = d.id AND oi.item_type = 'deal'
                            WHERE oi.order_id = ?");
$item_stmt->execute([$order_id]);
$items = $item_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo strtoupper($type); ?> - #<?php echo $order['order_number']; ?></title>
    <?php
    $faviconPath = !empty($settings['restaurant_logo']) ? $settings['restaurant_logo'] : 'assets/img/alam-logo.png';
    $ext = pathinfo($faviconPath, PATHINFO_EXTENSION);
    $mimeType = ($ext == 'ico') ? 'image/x-icon' : 'image/png'; // Default to png for most logos
    ?>
    <link rel="icon" href="<?php echo $faviconPath; ?>" type="<?php echo $mimeType; ?>">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #fff;
            color: #000;
            font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.1;
            margin: 0;
            padding: 0;
            font-weight: 600;
            letter-spacing: 0.1px;
            -webkit-print-color-adjust: exact;
            -webkit-font-smoothing: none;
            text-rendering: geometricPrecision;
        }

        .receipt-container {
            width: 44mm;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        .header {
            text-align: center;
            margin-bottom: 5px;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
        }

        .header img {
            max-width: 65px;
            max-height: 65px;
            margin: 0 auto 8px;
            display: block;
            filter: brightness(0);
        }

        .header h2 {
            margin: 2px 0;
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            color: #000;
            white-space: nowrap;
            letter-spacing: -0.3px;
        }

        .header p {
            margin: 0;
            font-size: 8.5px;
            font-weight: 600;
            text-transform: uppercase;
            color: #000;
        }

        .type-label {
            font-size: 9px;
            font-weight: 700;
            border: 1.5px solid #000;
            display: inline-block;
            padding: 2px 4px;
            margin: 4px 0;
            text-transform: uppercase;
            color: #000;
        }

        .info-section {
            margin: 4px 0;
            font-size: 8.5px;
            color: #000;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5px;
        }

        .divider {
            border-top: 1px dashed #000;
            margin: 3px 0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        .table th {
            border-bottom: 1.2px solid #000;
            padding: 2.5px 0;
            font-size: 8.5px;
            text-transform: uppercase;
            font-weight: 700;
            text-align: left;
            color: #000;
        }

        .table td {
            padding: 2.5px 0;
            font-size: 9px;
            vertical-align: top;
            font-weight: 600;
            word-wrap: break-word;
            color: #000;
        }

        .text-right {
            text-align: right !important;
        }

        .text-center {
            text-align: center !important;
        }

        .item-name {
            font-weight: 600;
            display: block;
            text-transform: uppercase;
            font-size: 9px;
            color: #000;
        }

        .item-qty {
            font-weight: 700;
            font-size: 10px;
            color: #000;
        }

        .totals {
            margin-top: 5px;
            border-top: 1px solid #000;
            padding-top: 3px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            margin-bottom: 1px;
            font-weight: 600;
            color: #000;
        }

        .grand-total {
            font-size: 11px;
            font-weight: 700;
            margin-top: 4px;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 4px 0;
            text-transform: uppercase;
            color: #000;
        }

        .footer {
            text-align: center;
            margin-top: 8px;
            font-size: 8.5px;
            font-weight: 600;
            border-top: 1px dashed #000;
            padding-top: 4px;
            text-transform: uppercase;
            color: #000;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            @page {
                margin: 0 !important;
                size: 58mm auto;
            }

            body {
                width: 58mm;
                margin: 0 !important;
                padding: 0 !important;
            }

            .receipt-container {
                width: 44mm;
                padding: 0;
                margin: 0;
            }

            .page-break {
                page-break-after: always;
                display: block;
                height: 1px;
            }
        }
    </style>
</head>

<body <?php echo !$isPreview ? 'onload="window.print(); setTimeout(window.close, 500);"' : ''; ?>>

    <?php
    $copies = 1;
    for ($i = 1; $i <= $copies; $i++):
        ?>
        <div class="receipt-container">
            <div class="header">
                <?php if ($type == 'customer'): ?>
                    <?php
                    $logoPath = !empty($settings['restaurant_logo']) ? $settings['restaurant_logo'] : 'assets/img/alam-logo.png';
                    if (file_exists($logoPath)):
                        ?>
                        <img src="<?php echo $logoPath; ?>" alt="Logo">
                    <?php endif; ?>
                    <h2><?php echo htmlspecialchars($settings['restaurant_name']); ?></h2>
                    <p><?php echo htmlspecialchars($settings['restaurant_address']); ?></p>
                    <p>Tel: <?php echo htmlspecialchars($settings['restaurant_phone']); ?></p>
                <?php endif; ?>

                <div class="type-label">
                    <?php echo ($type == 'kot') ? "KITCHEN ORDER TICKET" : "SALES RECEIPT"; ?>
                </div>
                <?php if ($type == 'kot'): ?>
                    <div style="font-size: 11px; font-weight: 800; margin-top: 5px;">TIME: <?php echo date('h:i:s A'); ?></div>
                <?php endif; ?>
            </div>

            <div class="info-section">
                <div class="info-row">
                    <span>INV: #<?php echo $order['order_number']; ?></span>
                    <span>DATE: <?php echo date('d-M-y'); ?></span>
                </div>
                <div class="info-row">
                    <span>TYP: <?php echo strtoupper($order['order_type']); ?></span>
                    <span>TBL: <?php echo $order['table_number'] ?: 'N/A'; ?></span>
                </div>
                <div class="info-row">
                    <span>WTR: <?php echo strtoupper(htmlspecialchars($order['waiter_name'] ?: 'N/A')); ?></span>
                    <span>CSH: <?php echo strtoupper(htmlspecialchars($order['created_by_name'] ?: 'N/A')); ?></span>
                </div>
                <?php if ($order['customer_name'] && $type == 'customer'): ?>
                    <div class="info-row" style="border-top: 1px dashed #000; padding-top:2px; margin-top:2px;">
                        <span>CUST: <?php echo strtoupper(htmlspecialchars($order['customer_name'])); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div class="divider"></div>

            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 45%;">PARTICULARS</th>
                        <th class="text-center" style="width: 12%;">QTY</th>
                        <?php if ($type == 'customer'): ?>
                            <th class="text-right" style="width: 18%;">RATE</th>
                            <th class="text-right" style="width: 25%;">AMT</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $kot_items = $items;
                    if ($type == 'kot') {
                        // Find the latest timestamp in the order
                        $max_time = '';
                        foreach ($items as $item) {
                            if (isset($item['created_at']) && $item['created_at'] > $max_time) {
                                $max_time = $item['created_at'];
                            }
                        }

                        // Filter for items added exactly at that latest timestamp
                        $kot_items = array_filter($items, function ($item) use ($max_time) {
                            return (isset($item['created_at']) && $item['created_at'] === $max_time);
                        });

                        // Fallback to all if filtering fails
                        if (empty($kot_items))
                            $kot_items = $items;
                    }

                    foreach ($kot_items as $item): ?>
                        <tr>
                            <td><span class="item-name"><?php echo strtoupper(htmlspecialchars($item['name'])); ?></span></td>
                            <td class="text-center item-qty"><?php echo $item['quantity']; ?></td>
                            <?php if ($type == 'customer'): ?>
                                <td class="text-right"><?php echo number_format($item['price'], 0); ?></td>
                                <td class="text-right"><?php echo number_format($item['total'], 0); ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($type == 'customer'):
                $total_qty = 0;
                foreach ($items as $item) {
                    $total_qty += $item['quantity'];
                }
                ?>
                <div class="totals">
                    <div class="total-row" style="border-bottom: 1px dotted #000; padding-bottom: 3px; margin-bottom: 3px;">
                        <span>TOTAL ITEMS:</span>
                        <span><?php echo $total_qty; ?></span>
                    </div>
                    <div class="total-row">
                        <span>SUBTOTAL:</span>
                        <span><?php echo number_format($order['subtotal'], 0); ?></span>
                    </div>
                    <?php if ($order['tax'] > 0): ?>
                        <div class="total-row">
                            <span>S.VC (<?php echo $settings['tax_percentage']; ?>%):</span>
                            <span><?php echo number_format($order['tax'], 0); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (isset($order['discount']) && $order['discount'] > 0): ?>
                        <div class="total-row">
                            <span>DISCOUNT:</span>
                            <span>-<?php echo number_format($order['discount'], 0); ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="total-row grand-total">
                        <span>NET AMOUNT:</span>
                        <span><?php echo number_format($order['grand_total'], 0); ?></span>
                    </div>

                    <div class="info-row" style="margin-top: 5px; justify-content: center;">
                        <span
                            style="border: 1px solid #000; padding: 2px 10px; font-weight: 500;"><?php echo strtoupper($order['payment_method']); ?>
                            PAID</span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="footer">
                <?php if ($type == 'customer'): ?>
                    <p style="font-size: 11px; margin-bottom: 5px; font-weight: 700;">THANK YOU VISIT AGAIN</p>
                    <div
                        style="margin-top: 8px; border-top: 1px dotted #000; padding-top: 5px; font-size: 8px; font-weight: 500; letter-spacing: 0.3px;">
                        SOFTWARE DEVELOPED BY:
                        <div style="font-weight: 700; font-size: 9px; margin-top: 2px;">HUSSNAIN ALI (0311-7685359)</div>
                    </div>
                <?php else: ?>
                    <p style="font-size: 11px; font-weight: 700;">--- SUPPLY TO TABLE ---</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($i < $copies): ?>
            <div class="page-break"></div>
        <?php endif; ?>

    <?php endfor; ?>

    <?php if ($isPreview): ?>
        <div class="no-print" style="text-align: center; margin-top: 20px; padding: 20px; background: #f0f0f0;">
            <button onclick="window.print()"
                style="padding: 10px 20px; font-weight: bold; background: #000; color: #fff; border: none; cursor: pointer;">PRINT
                RECEIPT</button>
        </div>
    <?php endif; ?>
</body>

</html>