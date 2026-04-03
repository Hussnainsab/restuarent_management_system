<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';
include 'includes/settings_helper.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';
$settings = get_settings($pdo);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Basic settings
    update_setting($pdo, 'restaurant_name', $_POST['restaurant_name']);
    update_setting($pdo, 'restaurant_address', $_POST['restaurant_address']);
    update_setting($pdo, 'restaurant_phone', $_POST['restaurant_phone']);
    update_setting($pdo, 'currency_symbol', $_POST['currency_symbol'] ?: 'Rs.');
    update_setting($pdo, 'tax_percentage', $_POST['tax_percentage'] ?: '2.5');

    // Logo upload
    if (isset($_FILES['restaurant_logo']) && $_FILES['restaurant_logo']['error'] == 0) {
        $target_dir = "assets/img/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["restaurant_logo"]["name"], PATHINFO_EXTENSION);
        $file_name = "logo_" . time() . "." . $file_ext;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["restaurant_logo"]["tmp_name"], $target_file)) {
            update_setting($pdo, 'restaurant_logo', $target_file);
        }
    }
    
    $message = "Settings updated successfully!";
    $settings = get_settings($pdo); // Refresh settings
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Global Settings | Alam RMS</title>
    <?php 
    $faviconPath = !empty($settings['restaurant_logo']) ? $settings['restaurant_logo'] : 'assets/img/alam-logo.png';
    $ext = pathinfo($faviconPath, PATHINFO_EXTENSION);
    $mimeType = ($ext == 'ico') ? 'image/x-icon' : 'image/png';
    ?>
    <link rel="icon" href="<?php echo $faviconPath; ?>" type="<?php echo $mimeType; ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .admin-card { background: rgba(37, 40, 54, 0.8); border-radius: 20px; padding: 40px; border: 1px solid var(--border-color); max-width: 800px; margin: 0 auto; }
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; margin-bottom: 10px; color: var(--text-muted); font-size: 14px; }
        .form-control { width: 100%; padding: 14px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 12px; color: #fff; outline: none; transition: 0.3s; }
        .form-control:focus { border-color: var(--accent); }
        .logo-preview { width: 100px; height: 100px; border-radius: 12px; object-fit: contain; background: #fff; padding: 5px; margin-bottom: 15px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Business Settings</h1>
            </header>

            <?php if ($message): ?>
                <div style="background: rgba(0,209,178,0.1); color: var(--accent); padding: 15px; border-radius: 12px; margin-bottom: 25px; text-align: center; border: 1px solid var(--accent);">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="admin-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Business Logo</label>
                        <img src="<?php echo $settings['restaurant_logo']; ?>" class="logo-preview">
                        <input type="file" name="restaurant_logo" class="form-control" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label>Restaurant Name</label>
                        <input type="text" name="restaurant_name" class="form-control" value="<?php echo htmlspecialchars($settings['restaurant_name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="restaurant_address" class="form-control" value="<?php echo htmlspecialchars($settings['restaurant_address']); ?>" required>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="restaurant_phone" class="form-control" value="<?php echo htmlspecialchars($settings['restaurant_phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Currency Symbol</label>
                            <input type="text" name="currency_symbol" class="form-control" value="<?php echo htmlspecialchars($settings['currency_symbol']); ?>" placeholder="Rs.">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Service Charges (%)</label>
                        <input type="number" step="0.1" name="tax_percentage" class="form-control" value="<?php echo htmlspecialchars($settings['tax_percentage']); ?>">
                    </div>

                    <button type="submit" class="pay-btn">Save All Changes</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
