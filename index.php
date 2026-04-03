<?php

include 'includes/auth_check.php';

include 'includes/db_connect.php';

include 'includes/settings_helper.php';



$settings = get_settings($pdo);



// Fetch categories for the filter bar

$stmt = $pdo->query("SELECT * FROM categories GROUP BY name ORDER BY id ASC");

$categories = $stmt->fetchAll();



// Get next order number based on MAX(id) to avoid gaps from deletions

$order_max_stmt = $pdo->query("SELECT MAX(id) FROM orders");

$max_id = $order_max_stmt->fetchColumn() ?: 0;

$next_order_id = $max_id + 1;

$next_order_number = "ORD-" . str_pad($next_order_id, 4, '0', STR_PAD_LEFT);

// Get today's total sale

$daily_total_stmt = $pdo->query("SELECT SUM(grand_total) FROM orders WHERE DATE(created_at) = CURDATE()");

$daily_total = $daily_total_stmt->fetchColumn() ?: 0;

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ALAM Café & Restaurant | Premium POS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

</head>

<body>

    <div class="app-container">

        <!-- Sidebar -->

        <?php include 'includes/sidebar.php'; ?>



        <!-- Main Content -->

        <main class="main-content">

            <header class="top-bar">

                <div class="header-left">

                    <span class="date-info">ISO - 0012 | <span id="current-date">Friday, 28 Nov 2025</span> | <span style="color: var(--gold); font-weight: bold;">Today's Sale: Rs. <?php echo number_format($daily_total, 2); ?></span></span>

                    <h1 style="font-size: 24px; margin-top: 10px;">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>

                </div>

                <div style="display: flex; gap: 15px; align-items: center;">

                    <div class="search-bar">

                        <i class="fas fa-search"></i>

                        <input type="text" id="product-search" placeholder="Search for food, coffee, etc.." autofocus>

                    </div>

                    <?php if ($_SESSION['role'] == 'admin'): ?>

                    <a href="admin_sales.php" class="pay-btn finance-btn" style="text-decoration: none; width: auto; padding: 10px 20px; background: rgba(255,255,255,0.05); border: 1px solid var(--accent); color: var(--accent); display: flex; align-items: center; gap: 8px;">

                        <i class="fas fa-chart-pie"></i> <span>Finance</span>

                    </a>

                    <?php endif; ?>

                </div>

            </header>



            <section class="categories-section">

                <h2>Categories</h2>

                <div class="categories-list">

                    <button class="category-btn active" data-id="all">

                        <span>All</span>

                    </button>

                    <?php foreach ($categories as $cat): ?>

                        <?php if (strtolower($cat['name']) !== 'all'): ?>

                        <button class="category-btn" data-id="<?php echo $cat['id']; ?>">

                            <span><?php echo ucwords(strtolower($cat['name'])); ?></span>

                        </button>

                        <?php endif; ?>

                    <?php endforeach; ?>

                </div>



            </section>



            <section class="products-section">

                <div class="section-header">

                    <h2>Choose Product</h2>

                </div>

                <div class="products-grid" id="products-grid">

                    <div class="loader">Loading products...</div>

                </div>

            </section>

        </main>



        <!-- Order Summary -->

        <section class="order-summary">

            <div class="summary-header">

                <div style="display: flex; gap: 10px; margin-bottom: 15px;">

                    <div class="table-selector" style="flex: 1;">

                        <!--<label for="table-id" style="font-size: 11px; color: var(--text-muted);">Table</label>-->

                        <select id="table-id" class="form-select" style="padding: 8px;">

                            <option value="">Table</option>

                            <?php

                            $stmt = $pdo->query("SELECT * FROM restaurant_tables WHERE status = 'available'");

                            while($row = $stmt->fetch()) {

                                echo "<option value='{$row['id']}'>{$row['table_number']}</option>";

                            }

                            ?>

                        </select>

                    </div>

                    <div class="staff-selector" style="flex: 1;">

                        <!--<label for="staff-id" style="font-size: 11px; color: var(--text-muted);">Staff</label>-->

                        <select id="staff-id" class="form-select" style="padding: 8px;">

                            <option value="">Select Staff</option>

                            <?php

                            $stmt = $pdo->query("SELECT id, full_name FROM employees WHERE designation LIKE '%Waiter%' AND status = 'active' ORDER BY full_name ASC");

                            while($row = $stmt->fetch()) {

                                echo "<option value='{$row['id']}'>{$row['full_name']}</option>";

                            }

                            ?>

                        </select>

                    </div>

                </div>

                

                <div style="display: flex; justify-content: space-between; align-items: start;">

                    <div>

                        <h3>Order Details</h3>

                        <p>Order #<span id="order-number"><?php echo $next_order_number; ?></span></p>

                    </div>

                    <button class="mobile-close-cart" onclick="document.body.classList.remove('show-mobile-cart')" style="display:none; background:none; border:none; color:var(--red); font-size:1.5rem; cursor:pointer;">

                        <i class="fas fa-times"></i>

                    </button>

                </div>

                <div class="order-type-tabs">

                    <button class="tab-btn active" data-type="Dine In">Dine In</button>

                    <button class="tab-btn" data-type="Takeaway">Takeaway</button>

                    <button class="tab-btn" data-type="Delivery">Delivery</button>

                </div>



                <div id="customer-info" style="display: none; margin-bottom: 20px;">

                    <div class="form-group" style="margin-bottom: 10px;">

                        <input type="text" id="cust-phone" class="form-select" placeholder="Phone Number" list="recent-customers">

                        <datalist id="recent-customers">

                            <?php

                            $stmt = $pdo->query("SELECT DISTINCT customer_phone, customer_name FROM orders WHERE customer_phone IS NOT NULL ORDER BY id DESC LIMIT 10");

                            while($row = $stmt->fetch()) {

                                echo "<option value='{$row['customer_phone']}'>{$row['customer_name']}</option>";

                            }

                            ?>

                        </datalist>

                    </div>

                    <div class="form-group">

                        <input type="text" id="cust-name" class="form-select" placeholder="Customer Name">

                    </div>

                </div>

            </div>



            <div class="order-details-wrapper">

                <h4>Order Details</h4>

                <div class="cart-items" id="cart-items">

                    <div class="empty-cart">No items in cart</div>

                </div>

            </div>



            <input type="hidden" id="service-charge-percent" value="<?php echo htmlspecialchars($settings['tax_percentage']); ?>">

            

            <div class="summary-footer">

                <!--<div class="payment-method">-->

                <!--    <p>Payment Method</p>-->

                <!--    <div class="method-options">-->

                <!--        <button class="method-btn active" data-method="Card"><i class="fas fa-credit-card"></i> <span>Card</span></button>-->

                <!--        <button class="method-btn" data-method="Cash"><i class="fas fa-money-bill-wave"></i> <span>Cash</span></button>-->

                <!--        <button class="method-btn" data-method="Online"><i class="fas fa-globe"></i> <span>Online</span></button>-->

                <!--    </div>-->

                <!--</div>-->



                <div class="totals">

                    <div class="total-row">

                        <span>Net Total</span>

                        <span id="subtotal">Rs. 0.00</span>

                    </div>

                    <div class="total-row">

                        <span>Service Charges</span>

                        <span id="tax">Rs. 0.00</span>

                    </div>

                    <div class="total-row" style="margin-top: 10px;">

                        <span>Discount (%)</span>

                        <input type="number" id="discount-percent" min="0" max="100" step="0.1" value="0" 

                               style="width: 80px; padding: 5px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 6px; color: #fff; text-align: right;">

                    </div>

                    <div class="total-row">

                        <span>Discount Amount</span>

                        <span id="discount-amount">Rs. 0.00</span>

                    </div>

                    <div class="total-row grand-total">

                        <span>Grand Total</span>

                        <span id="grand-total">Rs. 0.00</span>

                    </div>

                </div>



                <button class="pay-btn" id="punch-order-btn" style="width: 100%;">Punch Order & Send to Kitchen</button>

            </div>

        </section>

    </div>



    <!-- Floating Running Orders Button -->

    <a href="admin_active_orders.php" class="floating-orders-btn">

        <i class="fas fa-receipt"></i>

        <div class="order-badge" id="pending-count">0</div>

    </a>





    <!-- Confirmation Modal -->

    <div id="orderConfirmationModal" class="modal">

        <div class="modal-content" style="max-width: 400px;">

            <h2 style="text-align: center; border-bottom: 1px dashed #444; padding-bottom: 10px;">Confirm Order?</h2>

            <div id="confirmation-details" style="margin: 15px 0; max-height: 300px; overflow-y: auto; font-family: monospace;">

                <!-- Details injected via JS -->

            </div>

            <div style="display: flex; gap: 10px; flex-direction: column;">

                <button class="pay-btn" id="final-confirm-btn" style="background: var(--accent); color: #000;">

                    <i class="fas fa-print"></i> Confirm & Print KOT

                </button>

                <button class="pay-btn" onclick="document.getElementById('orderConfirmationModal').style.display='none'" style="background: transparent; border: 1px solid var(--accent); color: var(--accent);">

                    <i class="fas fa-edit"></i> Edit Order

                </button>

            </div>

        </div>

    </div>



    <script src="assets/js/script.js?v=1.1"></script>

</body>

</html>

