<?php

$current_page = basename($_SERVER['PHP_SELF']);

?>

<aside class="sidebar">

    <div class="logo">

        <i class="fas fa-utensils"></i>

    </div>

    <nav class="nav-menu">

        <a href="index.php" class="nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" title="POS">

            <i class="fas fa-home"></i>

        </a>

        <a href="admin_active_orders.php" class="nav-item <?php echo $current_page == 'admin_active_orders.php' ? 'active' : ''; ?>" title="Active Orders">

            <i class="fas fa-file-invoice-dollar"></i>

        </a>



        

        <?php if (isset($_SESSION['role'])): ?>

            <?php if ($_SESSION['role'] == 'staff' || $_SESSION['role'] == 'admin'): ?>

                <a href="admin_sales.php" class="nav-item <?php echo $current_page == 'admin_sales.php' ? 'active' : ''; ?>" title="Sales History">

                    <i class="fas fa-history"></i>

                </a>

                <a href="admin_category_analytics.php" class="nav-item <?php echo $current_page == 'admin_category_analytics.php' ? 'active' : ''; ?>" title="Category Reports">

                    <i class="fas fa-chart-line"></i>

                </a>

            <?php endif; ?>



            <?php if ($_SESSION['role'] == 'admin'): ?>

                <a href="admin_products.php" class="nav-item <?php echo $current_page == 'admin_products.php' ? 'active' : ''; ?>" title="Manage Products">

                    <i class="fas fa-box"></i>

                </a>

                <a href="admin_users.php" class="nav-item <?php echo $current_page == 'admin_users.php' ? 'active' : ''; ?>" title="Manage Users">

                    <i class="fas fa-users"></i>

                </a>

                <a href="admin_employees.php" class="nav-item <?php echo $current_page == 'admin_employees.php' ? 'active' : ''; ?>" title="HRM">

                    <i class="fas fa-user-tie"></i>

                </a>

                <a href="admin_salaries.php" class="nav-item <?php echo $current_page == 'admin_salaries.php' ? 'active' : ''; ?>" title="Salaries">

                    <i class="fas fa-hand-holding-usd"></i>

                </a>

                <a href="admin_tables.php" class="nav-item <?php echo $current_page == 'admin_tables.php' ? 'active' : ''; ?>" title="Manage Tables">

                    <i class="fas fa-chair"></i>

                </a>

                <a href="admin_expenses.php" class="nav-item <?php echo $current_page == 'admin_expenses.php' ? 'active' : ''; ?>" title="Expenses">

                    <i class="fas fa-wallet"></i>

                </a>

                <a href="admin_settings.php" class="nav-item <?php echo $current_page == 'admin_settings.php' ? 'active' : ''; ?>" title="Settings">

                    <i class="fas fa-cog"></i>

                </a>

            <?php endif; ?>

        <?php endif; ?>

    </nav>

    <div class="logout">

        <a href="logout.php" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

    </div>

</aside>



<!-- Mobile Bottom Navigation -->

<div class="mobile-bottom-nav">

    <a href="index.php" class="mobile-nav-item <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">

        <i class="fas fa-home"></i>

    </a>

    

    <a href="javascript:void(0)" onclick="toggleMobileCart()" class="mobile-nav-item" id="mobile-cart-btn">

        <i class="fas fa-shopping-cart"></i>

        <!-- You can add a badge here dynamically via JS if needed -->

    </a>



    <div class="mobile-nav-center">

        <a href="<?php echo ($_SESSION['role'] == 'admin') ? 'admin_sales.php' : 'index.php'; ?>" class="center-btn">

            <i class="fas fa-th-large"></i>

        </a>

    </div>



    <a href="admin_active_orders.php" class="mobile-nav-item <?php echo $current_page == 'admin_active_orders.php' ? 'active' : ''; ?>">

        <i class="fas fa-clock"></i>

    </a>



    <a href="javascript:void(0)" onclick="toggleAdminMenu()" class="mobile-nav-item">

        <i class="fas fa-bars"></i>

    </a>

</div>



<!-- Mobile Admin Menu Overlay -->

<div class="mobile-admin-overlay" id="mobileAdminMenu">

    <div class="menu-header">

        <h3>Admin Menu</h3>

        <button onclick="toggleAdminMenu()"><i class="fas fa-times"></i></button>

    </div>

    <div class="menu-content">

        <a href="admin_category_analytics.php" class="mobile-menu-item <?php echo $current_page == 'admin_category_analytics.php' ? 'active' : ''; ?>">

            <i class="fas fa-chart-line"></i>

            <span>Analytics</span>

        </a>

        <a href="admin_sales.php" class="mobile-menu-item <?php echo $current_page == 'admin_sales.php' ? 'active' : ''; ?>">

            <i class="fas fa-history"></i>

            <span>Sales History</span>

        </a>

        <a href="admin_expenses.php" class="mobile-menu-item <?php echo $current_page == 'admin_expenses.php' ? 'active' : ''; ?>">

            <i class="fas fa-wallet"></i>

            <span>Expenses</span>

        </a>

        <a href="admin_products.php" class="mobile-menu-item <?php echo $current_page == 'admin_products.php' ? 'active' : ''; ?>">

            <i class="fas fa-box"></i>

            <span>Products</span>

        </a>

        <a href="admin_employees.php" class="mobile-menu-item <?php echo $current_page == 'admin_employees.php' ? 'active' : ''; ?>">

            <i class="fas fa-user-tie"></i>

            <span>Staff HRM</span>

        </a>

        <a href="logout.php" class="mobile-menu-item" style="color: #ea7c69;">

            <i class="fas fa-sign-out-alt"></i>

            <span>Logout</span>

        </a>

    </div>

</div>



<style>

.mobile-admin-overlay {

    position: fixed;

    bottom: -100%;

    left: 0;

    width: 100%;

    height: auto;

    max-height: 80vh;

    background: #1a1a1a;

    z-index: 3001;

    border-radius: 25px 25px 0 0;

    padding: 20px;

    transition: bottom 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);

    border-top: 1px solid rgba(212, 175, 55, 0.2);

    box-shadow: 0 -10px 40px rgba(0,0,0,0.8);

}

.mobile-admin-overlay.active {

    bottom: 0;

}

.menu-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 25px;

    padding-bottom: 15px;

    border-bottom: 1px solid rgba(255,255,255,0.05);

}

.menu-header h3 { font-size: 1.2rem; color: var(--accent); }

.menu-header button { background: none; border: none; color: #fff; font-size: 1.5rem; }



.menu-content {

    display: grid;

    grid-template-columns: repeat(3, 1fr);

    gap: 15px;

    padding-bottom: 30px;

}

.mobile-menu-item {

    display: flex;

    flex-direction: column;

    align-items: center;

    gap: 10px;

    background: rgba(255,255,255,0.03);

    padding: 15px 10px;

    border-radius: 15px;

    text-decoration: none;

    color: #fff;

    font-size: 0.8rem;

    transition: all 0.2s;

    border: 1px solid transparent;

}

.mobile-menu-item i { font-size: 1.5rem; color: var(--accent); }

.mobile-menu-item.active {

    background: rgba(212, 175, 55, 0.1);

    border-color: var(--accent);

}

.mobile-menu-item span { color: #888; text-align: center; }

.mobile-menu-item.active span { color: #fff; }



@media (max-width: 400px) {

    .menu-content { grid-template-columns: repeat(2, 1fr); }

}

</style>



<script>

function toggleAdminMenu() {

    document.getElementById('mobileAdminMenu').classList.toggle('active');

}



function toggleMobileCart() {

    // If we are on index.php, toggle the cart view

    if (window.location.pathname.includes('index.php') || window.location.pathname.endsWith('/')) {

        document.body.classList.toggle('show-mobile-cart');

    } else {

        // If not on POS, go there

        window.location.href = 'index.php?show_cart=1';

    }

}



// Check URL param to open cart automatically if redirected

if (new URLSearchParams(window.location.search).get('show_cart')) {

    document.body.classList.add('show-mobile-cart');

}



// Pending Order Timeout Notification System

let notifiedOrders = JSON.parse(localStorage.getItem('notified_orders') || '[]');



function checkTimeouts() {

    // Dynamically get root path to avoid relative issues on live

    const rootPath = window.location.origin + window.location.pathname.split('/').slice(0, -1).join('/') + '/';

    const limit = 1; // Testing 1 min, change to 15 later



    fetch(rootPath + 'ajax/get_order_timeouts.php?limit=' + limit)

        .then(res => res.json())

        .then(data => {

            console.log('Timeout check:', data); // See this in browser (F12) 

            if (data.success && data.timeouts.length > 0) {

                data.timeouts.forEach(order => {

                    if (!notifiedOrders.includes(order.order_number)) {

                        showOrderNotification(order);

                        notifiedOrders.push(order.order_number);

                        if (notifiedOrders.length > 100) notifiedOrders.shift();

                        localStorage.setItem('notified_orders', JSON.stringify(notifiedOrders));

                    }

                });

            }

        })

        .catch(err => console.error('Notification Error:', err));

}



function showOrderNotification(order) {

    const title = `🚨 Order Pending: #${order.order_number}`;

    const location = order.table_id ? `Table ${order.table_id}` : order.order_type;

    const body = `Order #${order.order_number} (${location}) is pending for ${order.minutes_ago} minutes!`;

    

    // 1. Browser Notification

    if ("Notification" in window) {

        if (Notification.permission === "granted") {

            new Notification(title, { body });

        } else if (Notification.permission !== "denied") {

            Notification.requestPermission();

        }

    }



    // 2. Visual Alert (Toast)

    const toast = document.createElement('div');

    toast.style.cssText = `

        position: fixed; top: 20px; right: 20px; 

        background: #ea7c69; color: white; padding: 15px 25px; 

        border-radius: 12px; z-index: 9999; box-shadow: 0 5px 15px rgba(0,0,0,0.3);

        border-left: 5px solid #fff; cursor: pointer;

        font-family: 'Outfit', sans-serif;

    `;

    toast.innerHTML = `<div style="display:flex; align-items:center; gap:12px;">

        <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>

        <div>

            <strong style="display:block; font-size: 1rem;">${title}</strong>

            <span style="font-size: 0.85rem; opacity: 0.9;">${body}</span>

        </div>

    </div>`;

    

    toast.onclick = () => window.location.href = 'admin_active_orders.php';

    document.body.appendChild(toast);

    

    // Play subtle alert sound

    try {

        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();

        const oscillator = audioCtx.createOscillator();

        const gainNode = audioCtx.createGain();

        oscillator.type = 'sine';

        oscillator.frequency.setValueAtTime(440, audioCtx.currentTime); 

        gainNode.gain.setValueAtTime(0.1, audioCtx.currentTime);

        oscillator.connect(gainNode);

        gainNode.connect(audioCtx.destination);

        oscillator.start();

        oscillator.stop(audioCtx.currentTime + 0.2);

    } catch(e) {}



    setTimeout(() => {

        toast.style.opacity = '0';

        toast.style.transition = 'opacity 0.5s';

        setTimeout(() => toast.remove(), 500);

    }, 10000);

}



// Request permission on first load

if ("Notification" in window && Notification.permission === "default") {

    Notification.requestPermission();

}



// Initial check and set interval (every 30 seconds)

checkTimeouts();

setInterval(checkTimeouts, 30000);

</script>

