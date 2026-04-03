<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

// Handle Add/Edit User
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = $_POST['user_id'] ?? null;
    $username = $_POST['username'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $role = $_POST['role'] ?? 'staff';

    if ($action == 'add') {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$username, $password, $full_name, $role])) {
            $message = "User added successfully!";
        }
    } elseif ($action == 'edit') {
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $password, $full_name, $role, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, full_name = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $full_name, $role, $user_id]);
        }
        $message = "User updated successfully!";
    } elseif ($action == 'delete') {
        // Check if user is trying to delete an admin
        $checkStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $checkStmt->execute([$user_id]);
        $userRole = $checkStmt->fetchColumn();
        
        if ($userRole === 'admin') {
            $message = "Cannot delete admin users! You can only edit them.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $message = "User deleted!";
        }
    }
}


// Handle Sales Filtering
$filter_type = $_GET['filter'] ?? 'daily';
$custom_start = $_GET['start'] ?? date('Y-m-d');
$custom_end = $_GET['end'] ?? date('Y-m-d');

// Determine date range for query
$start_date = date('Y-m-d'); 
$end_date = date('Y-m-d');

if ($filter_type == 'daily') {
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d');
} elseif ($filter_type == 'weekly') {
    $start_date = date('Y-m-d', strtotime('monday this week'));
    $end_date = date('Y-m-d', strtotime('sunday this week'));
} elseif ($filter_type == 'monthly') {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
} elseif ($filter_type == 'yearly') {
    $start_date = date('Y-01-01');
    $end_date = date('Y-12-31');
} elseif ($filter_type == 'custom') {
    $start_date = $custom_start;
    $end_date = $custom_end;
}

// Fetch users with their sales for the selected period
$sql = "SELECT u.*, 
        (SELECT COALESCE(SUM(grand_total), 0) FROM orders o 
         WHERE o.created_by = u.id 
         AND o.status = 'completed' 
         AND DATE(o.created_at) BETWEEN ? AND ?) as period_sales 
        FROM users u ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(37, 40, 54, 0.7);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 20px;
        }
        .admin-table th, .admin-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        .admin-table th {
            background: rgba(255, 255, 255, 0.05);
            color: var(--accent);
            font-weight: 600;
        }
        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            margin-right: 5px;
            font-size: 14px;
        }
        .btn-edit { background: var(--accent); color: #fff; }
        .btn-delete { background: var(--red); color: #fff; }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background: var(--card-bg);
            margin: 10% auto;
            padding: 30px;
            width: 400px;
            border-radius: 20px;
            border: 1px solid var(--border-color);
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: var(--text-muted); }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            background: var(--input-bg);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: #fff;
        }
        .submit-btn {
            width: 100%;
            padding: 12px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }
        .filter-bar {
            background: rgba(255,255,255,0.05);
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-select {
            padding: 10px;
            border-radius: 8px;
            background: var(--dark);
            color: #fff;
            border: 1px solid var(--border-color);
        }
        select option {
            background-color: var(--card-bg); /* Or specific dark color */
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Manage Users</h1>
                <button class="pay-btn" style="width: auto; padding: 10px 20px;" onclick="openModal('add')">Add New User</button>
            </header>

            <?php if ($message): ?>
                <div style="background: rgba(0,209,178,0.1); color: var(--accent); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="filter-bar">
                <span style="color: var(--accent); font-weight: bold;">Check Sales:</span>
                <form method="GET" style="display: flex; gap: 10px; align-items: center;">
                    <select name="filter" class="filter-select" onchange="this.form.submit()" id="filterType">
                        <option value="daily" <?php echo $filter_type == 'daily' ? 'selected' : ''; ?>>Today</option>
                        <option value="weekly" <?php echo $filter_type == 'weekly' ? 'selected' : ''; ?>>This Week</option>
                        <option value="monthly" <?php echo $filter_type == 'monthly' ? 'selected' : ''; ?>>This Month</option>
                        <option value="yearly" <?php echo $filter_type == 'yearly' ? 'selected' : ''; ?>>This Year</option>
                        <option value="custom" <?php echo $filter_type == 'custom' ? 'selected' : ''; ?>>Custom Range</option>
                    </select>
                    
                    <div id="customDateRange" style="display: <?php echo $filter_type == 'custom' ? 'flex' : 'none'; ?>; gap: 10px;">
                        <input type="date" name="start" value="<?php echo $custom_start; ?>" class="filter-select">
                        <span style="color:#fff; align-self:center;">to</span>
                        <input type="date" name="end" value="<?php echo $custom_end; ?>" class="filter-select">
                        <button type="submit" class="pay-btn" style="width: auto; padding: 10px;">View</button>
                    </div>
                </form>
                <span style="margin-left: auto; color: #888; font-size: 0.9rem;">
                    Period: <span style="color: #fff;"><?php echo date('d M Y', strtotime($start_date)); ?></span> to <span style="color: #fff;"><?php echo date('d M Y', strtotime($end_date)); ?></span>
                </span>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Sales (Selected Period)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><span style="text-transform: capitalize;"><?php echo $user['role']; ?></span></td>
                        <td>
                            <span style="color: var(--accent); font-weight: bold;">
                                Rs. <?php echo number_format($user['period_sales'], 2); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-action btn-edit" onclick='editUser(<?php echo json_encode($user); ?>)'>Edit</button>
                            <?php if ($user['role'] !== 'admin'): ?>
                            <form action="" method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <button type="submit" class="btn-action btn-delete" onclick="return confirm('Are you sure?')">Delete</button>
                            </form>
                            <?php else: ?>
                            <span style="color: var(--gold); font-size: 12px;">Admin (Cannot Delete)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>

    <!-- Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle" style="margin-bottom: 20px;">Add New User</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="user_id" id="userId">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" id="username" required>
                </div>
                <div class="form-group">
                    <label>Password (leave blank to keep current if editing)</label>
                    <input type="password" name="password" id="password">
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="fullName" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="role">
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="submit-btn" id="modalSubmit">Add User</button>
                <button type="button" class="submit-btn" style="background: transparent; margin-top: 10px;" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(action) {
            document.getElementById('userModal').style.display = 'block';
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').innerText = action === 'add' ? 'Add New User' : 'Edit User';
            document.getElementById('modalSubmit').innerText = action === 'add' ? 'Add User' : 'Update User';
            if(action === 'add') {
                document.getElementById('userId').value = '';
                document.getElementById('username').value = '';
                document.getElementById('fullName').value = '';
                document.getElementById('password').required = true;
            }
        }

        function closeModal() {
            document.getElementById('userModal').style.display = 'none';
        }

        function editUser(user) {
            openModal('edit');
            document.getElementById('userId').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('fullName').value = user.full_name;
            document.getElementById('role').value = user.role;
            document.getElementById('password').required = false;
        }
    </script>
</body>
</html>
