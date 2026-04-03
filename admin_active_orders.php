<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

// Fetch pending orders
$stmt = $pdo->query("SELECT o.*, t.table_number, u.full_name as waiter_name 
                    FROM orders o 
                    LEFT JOIN restaurant_tables t ON o.table_id = t.id 
                    LEFT JOIN employees u ON o.staff_id = u.id 
                    WHERE o.status = 'pending' 
                    ORDER BY o.created_at DESC");
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Orders | Running Bills</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <div>
                    <h1>Active Orders (Running Bills)</h1>
                    <p style="color: #666; font-size: 0.9rem;">Manage unpaid receipts and clear tables</p>
                </div>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <div class="search-bar" style="width: 250px; margin: 0;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="order-search" placeholder="Search Table/Order #..." oninput="filterOrders()">
                    </div>
                </div>
            </header>

            <!-- Table Filters -->
            <section class="categories-section" style="margin-top: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                    <div class="categories-list" id="table-filter-list" style="margin: 0;">
                        <button class="category-btn active" onclick="filterByType('all')">All Orders</button>
                        <button class="category-btn" onclick="filterByType('Dine In')">Dine In</button>
                        <button class="category-btn" onclick="filterByType('Takeaway')">Takeaway</button>
                        <button class="category-btn" onclick="filterByType('Delivery')">Delivery</button>
                    </div>

                    <div id="table-select-filter" style="display: none; align-items: center; gap: 10px; background: rgba(255,255,255,0.05); padding: 8px 15px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.1);">
                        <label style="color: var(--accent); font-size: 0.85rem; font-weight: 500;">Filter by Table:</label>
                        <select onchange="filterByTable(this.value)" style="background: transparent; color: #fff; border: none; font-size: 0.9rem; outline: none; cursor: pointer;">
                            <option value="all" style="background: var(--dark);">All Tables</option>
                            <?php
                            $t_stmt = $pdo->query("SELECT * FROM restaurant_tables ORDER BY table_number ASC");
                            while($t = $t_stmt->fetch()) {
                                echo "<option value='{$t['table_number']}' style='background: var(--dark);'>Table {$t['table_number']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </section>

            <div class="orders-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; margin-top: 30px;">
                <?php if (empty($orders)): ?>
                    <div style="grid-column: 1/-1; text-align: center; padding: 100px; color: #666; background: rgba(0,0,0,0.1); border-radius: 20px;">
                        <i class="fas fa-check-circle fa-3x" style="color: var(--gold); margin-bottom: 20px;"></i>
                        <p style="font-size: 1.2rem;">All clear! No pending orders.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card" 
                             data-type="<?php echo $order['order_type']; ?>" 
                             data-table="<?php echo $order['table_number'] ?: ''; ?>"
                             data-search="<?php echo strtolower(($order['table_number'] ?: $order['order_type']) . ' #' . $order['order_number'] . ' ' . ($order['waiter_name'] ?: '')); ?>"
                             style="background: var(--dark-secondary); padding: 25px; border-radius: 20px; border-left: 5px solid var(--accent); box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                                <span style="font-weight: 700; color: var(--accent); font-size: 1.1rem;">#<?php echo $order['order_number']; ?></span>
                                <span style="font-size: 12px; color: #000; background: #fff; padding: 4px 8px; border-radius: 6px;">
                                    <?php echo date('h:i A', strtotime($order['created_at'])); ?>
                                </span>
                            </div>
                            
                            <div style="margin-bottom: 20px;">
                                <h3 style="font-size: 1.3rem; margin-bottom: 5px;">
                                    <?php 
                                    if ($order['table_number']) {
                                        // If table number already starts with 'Table', don't add it again
                                        echo (stripos($order['table_number'], 'Table') === 0) ? $order['table_number'] : 'Table '.$order['table_number'];
                                    } else {
                                        echo $order['order_type'];
                                    }
                                    ?>
                                </h3>
                                <p style="font-size: 0.9rem; color: #888;">
                                    <i class="fas fa-user-ninja" style="color: var(--accent); margin-right: 5px;"></i> 
                                    Waiter: <?php echo htmlspecialchars($order['waiter_name'] ?: 'Not Specified'); ?>
                                </p>
                            </div>

                            <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 12px; margin-bottom: 25px;">
                                <span style="display: block; font-size: 0.8rem; color: #666; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 1px;">Estimated Total</span>
                                <span style="font-size: 1.6rem; font-weight: 800; color: #fff;">Rs. <?php echo number_format($order['grand_total'], 2); ?></span>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <button onclick="settleOrder(<?php echo $order['id']; ?>)" class="pay-btn" style="flex: 2; padding: 15px; font-size: 16px; background: #fff; color: #000; border-radius: 12px;">
                                    <i class="fas fa-money-check-alt"></i> Paid & Print
                                </button>
                                <a href="index.php?resume_order_id=<?php echo $order['id']; ?>" class="pay-btn" style="flex: 1; padding: 15px; font-size: 14px; text-align: center; background: #d4af37; border-radius: 12px; color: #fff; text-decoration: none;">
                                    Add Items
                                </a>

                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Payment Confirmation Modal -->
    <div id="paymentModal" class="modal" style="display:none; position:fixed; z-index:9999; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.8); backdrop-filter: blur(5px);">
        <div class="modal-content" style="background-color:#252836; margin:10% auto; padding:25px; border-radius:15px; width:400px; max-width:90%; box-shadow: 0 10px 40px rgba(0,0,0,0.5); border: 1px solid #444;">
            <div style="text-align: center; border-bottom: 1px dashed #555; padding-bottom: 15px; margin-bottom: 15px;">
                <h2 style="color: #fff; margin: 0; font-size: 1.5rem;">Confirm Payment</h2>
                <p style="color: #888; font-size: 0.9rem; margin-top: 5px;">Order #<span id="pay-order-number"></span></p>
            </div>
            
            <div id="pay-order-items" style="max-height: 250px; overflow-y: auto; margin-bottom: 20px; font-size: 0.95rem; color: #ddd;">
                <div style="text-align:center; padding: 20px;">Loading details...</div>
            </div>

            <div style="background: rgba(255,255,255,0.05); padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center;">
                <span style="display: block; color: var(--gold); font-size: 0.8rem; text-transform: uppercase; margin-bottom: 5px;">Total Payable</span>
                <span id="pay-grand-total" style="font-size: 1.8rem; font-weight: 800; color: #fff;">Rs. 0.00</span>
            </div>

            <!-- New Payment Method Selector -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 0.8rem; color: #888; margin-bottom: 8px; text-transform: uppercase;">Payment Method</label>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;">
                    <button class="method-btn active" data-method="Cash" onclick="setMethod(this)" style="padding: 10px; border-radius: 10px; border: 1px solid #555; background: rgba(0,0,0,0.2); color: #fff; cursor: pointer;">
                        <i class="fas fa-money-bill-wave"></i><span style="font-size: 0.7rem;">Cash</span>
                    </button>
                    <button class="method-btn" data-method="Card" onclick="setMethod(this)" style="padding: 10px; border-radius: 10px; border: 1px solid #555; background: rgba(0,0,0,0.2); color: #fff; cursor: pointer;">
                        <i class="fas fa-credit-card"></i><span style="font-size: 0.7rem;">Card</span>
                    </button>
                    <button class="method-btn" data-method="Online" onclick="setMethod(this)" style="padding: 10px; border-radius: 10px; border: 1px solid #555; background: rgba(0,0,0,0.2); color: #fff; cursor: pointer;">
                        <i class="fas fa-globe"></i><span style="font-size: 0.7rem;">Online</span>
                    </button>
                </div>
                <input type="hidden" id="selected-payment-method" value="Cash">
            </div>

            <div style="display: flex; gap: 10px;">
                <input type="hidden" id="pay-order-id">
                <button onclick="confirmSettlement()" id="pay-confirm-btn" class="pay-btn" style="flex: 2; background: #fff; color: #000;">
                    <i class="fas fa-print"></i> Confirm & Print
                </button>
                <button onclick="closePaymentModal()" class="pay-btn" style="flex: 1; background: transparent; border: 1px solid #666; color: #ccc;">
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <script>
        function filterOrders() {
            const query = document.getElementById('order-search').value.toLowerCase();
            const cards = document.querySelectorAll('.order-card');
            cards.forEach(card => {
                const searchData = card.dataset.search;
                card.style.display = searchData.includes(query) ? 'block' : 'none';
            });
        }

        function filterByType(type) {
            document.querySelectorAll('#table-filter-list .category-btn').forEach(btn => {
                btn.classList.toggle('active', btn.innerText.toLowerCase() === type.toLowerCase() || (type === 'all' && btn.innerText.includes('All')));
            });
            document.getElementById('table-select-filter').style.display = (type === 'Dine In' || type === 'all') ? 'flex' : 'none';
            const cards = document.querySelectorAll('.order-card');
            cards.forEach(card => {
                const cardType = card.dataset.type;
                if(type === 'all' || cardType === type) card.style.display = 'block';
                else card.style.display = 'none';
            });
        }

        function filterByTable(tableNum) {
            const cards = document.querySelectorAll('.order-card');
            cards.forEach(card => {
                const cardTable = card.dataset.table;
                const cardType = card.dataset.type;
                if(tableNum === 'all') {
                    const activeType = document.querySelector('#table-filter-list .category-btn.active').innerText;
                    if(activeType.includes('All') || cardType === activeType) card.style.display = 'block';
                } else {
                    if(cardTable === tableNum) card.style.display = 'block';
                    else card.style.display = 'none';
                }
            });
        }

        function settleOrder(orderId) {
            // Show Modal immediately
            document.getElementById('paymentModal').style.display = 'block';
            document.getElementById('pay-order-id').value = orderId;
            document.getElementById('pay-order-items').innerHTML = '<div style="text-align:center; padding: 20px;">Fetching details...</div>';
            
            // Fetch Details
            fetch(`ajax/get_order_details.php?order_id=${orderId}`)
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const o = data.order;
                        document.getElementById('pay-order-number').innerText = o.order_number;
                        document.getElementById('pay-grand-total').innerText = 'Rs. ' + parseFloat(o.grand_total).toFixed(2);
                        
                        let html = '<table style="width:100%; border-collapse:collapse;">';
                        o.items.forEach(item => {
                            html += `<tr style="border-bottom:1px dashed #444;">
                                <td style="padding:8px 0;">${item.product_name}</td>
                                <td style="text-align:center; width:40px;">x${item.quantity}</td>
                                <td style="text-align:right; width:80px;">${parseFloat(item.price * item.quantity).toFixed(0)}</td>
                            </tr>`;
                        });
                        html += '</table>';
                        document.getElementById('pay-order-items').innerHTML = html;
                    }
                });
        }

        function confirmSettlement() {
            const orderId = document.getElementById('pay-order-id').value;
            const btn = document.getElementById('pay-confirm-btn');
            
            const method = document.getElementById('selected-payment-method').value;
            
            btn.disabled = true;
            btn.innerText = 'Processing...';

            fetch('ajax/settle_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    order_id: orderId,
                    payment_method: method
                })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    window.open(`print_receipt.php?order_id=${orderId}&type=customer`, '_blank', 'width=450,height=700');
                    closePaymentModal();
                    setTimeout(() => location.reload(), 500); // Fast refresh
                } else {
                    alert('Error: ' + data.message);
                    btn.disabled = false;
                    btn.innerText = 'Confirm & Print';
                }
            });
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').style.display = 'none';
        }
        
        function setMethod(btn) {
            // Remove active class from all method buttons
            document.querySelectorAll('.method-btn').forEach(b => {
                b.classList.remove('active');
                b.style.borderColor = '#555';
                b.style.background = 'rgba(0,0,0,0.2)';
            });

            // Add active class to clicked button
            btn.classList.add('active');
            btn.style.borderColor = 'var(--accent)';
            btn.style.background = 'rgba(212, 175, 55, 0.1)';
            
            // Set the hidden input value
            document.getElementById('selected-payment-method').value = btn.dataset.method;
        }

        // Close modal if clicked outside
        window.onclick = function(event) {
            const modal = document.getElementById('paymentModal');
            if (event.target == modal) {
                closePaymentModal();
            }
        }
    </script>
</body>
</html>
