<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $deal_id = $_POST['deal_id'] ?? null;
    
    $name = $_POST['name'] ?? '';
    $deal_size = $_POST['deal_size'] ?? 'Small';
    $price = $_POST['price'] ?? 0;
    $persons = $_POST['persons'] ?? 1;
    $ingredients = $_POST['ingredients'] ?? '';
    $image_url = $_POST['image_url'] ?? '';

    // Handle Image Upload
    if (isset($_FILES['deal_image']) && $_FILES['deal_image']['error'] == 0) {
        $target_dir = "assets/img/products/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["deal_image"]["name"], PATHINFO_EXTENSION);
        $file_name = "deal_" . time() . "_" . uniqid() . "." . $file_ext;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["deal_image"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        }
    }

    if ($action == 'add') {
        $stmt = $pdo->prepare("INSERT INTO deals (name, deal_size, price, persons, ingredients, image_url) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $deal_size, $price, $persons, $ingredients, $image_url]);
        $message = "Deal added successfully!";
    } elseif ($action == 'edit') {
        $stmt = $pdo->prepare("UPDATE deals SET name = ?, deal_size = ?, price = ?, persons = ?, ingredients = ?, image_url = ? WHERE id = ?");
        $stmt->execute([$name, $deal_size, $price, $persons, $ingredients, $image_url, $deal_id]);
        $message = "Deal updated successfully!";
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM deals WHERE id = ?");
        $stmt->execute([$deal_id]);
        $message = "Deal deleted!";
    }
}

$deals = $pdo->query("SELECT * FROM deals ORDER BY deal_size, price ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Deals | Antigravity RMS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .deals-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px; }
        .deal-card { background: rgba(37, 40, 54, 0.9); border-radius: 20px; padding: 20px; border: 2px solid var(--accent); position: relative; }
        .deal-card img { width: 100%; height: 200px; object-fit: cover; border-radius: 12px; margin-bottom: 15px; }
        .deal-badge { position: absolute; top: 15px; right: 15px; background: var(--accent); color: #000; padding: 8px 15px; border-radius: 20px; font-weight: bold; font-size: 14px; }
        .ingredients-list { background: rgba(0,0,0,0.3); padding: 15px; border-radius: 10px; margin: 10px 0; max-height: 150px; overflow-y: auto; }
        .ingredients-list p { margin: 5px 0; font-size: 13px; color: #ddd; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); }
        .modal-content { background: var(--card-bg); margin: 2% auto; padding: 30px; width: 600px; border-radius: 20px; border: 1px solid var(--border-color); max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: var(--text-muted); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 8px; color: #fff; }
        .form-group textarea { min-height: 120px; resize: vertical; }
        .submit-btn { width: 100%; padding: 12px; background: var(--accent); color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-action { padding: 8px 15px; border-radius: 8px; border: none; cursor: pointer; margin-right: 5px; font-size: 14px; }
        .btn-edit { background: var(--accent); color: #fff; }
        .btn-delete { background: var(--red); color: #fff; }
    </style>
</head>
<body>
    <div class="app-container">
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Manage Deals</h1>
                <button class="pay-btn" style="width: auto; padding: 10px 20px;" onclick="openModal('add')">
                    <i class="fas fa-plus"></i> Add New Deal
                </button>
            </header>

            <?php if ($message): ?>
                <div style="background: rgba(212, 175, 55, 0.1); color: var(--accent); padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--accent);">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="deals-grid">
                <?php foreach ($deals as $deal): ?>
                <div class="deal-card">
                    <div class="deal-badge">
                        <?php 
                        $badges = ['Small'=>'S', 'Medium'=>'M', 'Large'=>'L'];
                        echo $badges[$deal['deal_size']] ?? $deal['deal_size']; 
                        ?>
                    </div>
                    <?php if ($deal['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($deal['image_url']); ?>" alt="<?php echo htmlspecialchars($deal['name']); ?>">
                    <?php endif; ?>
                    
                    <h3 style="color: var(--accent); margin-bottom: 10px;"><?php echo htmlspecialchars($deal['name']); ?></h3>
                    <p style="font-size: 24px; font-weight: bold; color: #fff; margin-bottom: 10px;">Rs. <?php echo number_format($deal['price'], 0); ?></p>
                    <p style="color: var(--text-muted); margin-bottom: 10px;">
                        <i class="fas fa-users"></i> <?php echo $deal['persons']; ?> Person<?php echo $deal['persons'] > 1 ? 's' : ''; ?> Deal
                    </p>
                    
                    <?php if ($deal['ingredients']): ?>
                    <div class="ingredients-list">
                        <strong style="color: var(--accent); display: block; margin-bottom: 8px;">Ingredients:</strong>
                        <?php 
                        $ingredients = explode(',', $deal['ingredients']);
                        foreach ($ingredients as $ing): 
                        ?>
                            <p>• <?php echo htmlspecialchars(trim($ing)); ?></p>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 15px; display: flex; gap: 10px;">
                        <button class="btn-action btn-edit" onclick='editDeal(<?php echo json_encode($deal); ?>)'>Edit</button>
                        <form action="" method="POST" style="display:inline; flex: 1;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="deal_id" value="<?php echo $deal['id']; ?>">
                            <button type="submit" class="btn-action btn-delete" style="width: 100%;" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- Modal -->
    <div id="dealModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Add New Deal</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="deal_id" id="dealId">
                
                <div class="form-group">
                    <label>Deal Name</label>
                    <input type="text" name="name" id="dealName" required>
                </div>
                
                <div class="form-group">
                    <label>Deal Size</label>
                    <select name="deal_size" id="dealSize">
                        <option value="Small">Small</option>
                        <option value="Medium">Medium</option>
                        <option value="Large">Large</option>
                    </select>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Price (Rs.)</label>
                        <input type="number" step="1" name="price" id="dealPrice" required>
                    </div>
                    <div class="form-group">
                        <label>Persons</label>
                        <input type="number" step="1" name="persons" id="dealPersons" value="1" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Ingredients (comma-separated)</label>
                    <textarea name="ingredients" id="dealIngredients" placeholder="e.g., Fish Tikka - 4 Piece, Chicken Tikka - 4 Piece, ..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Image URL (or upload below)</label>
                    <input type="text" name="image_url" id="imageUrl">
                </div>
                <div class="form-group">
                    <label>Upload Image</label>
                    <input type="file" name="deal_image" accept="image/*">
                </div>

                <button type="submit" class="submit-btn" id="modalSubmit">Save Deal</button>
                <button type="button" class="submit-btn" style="background: transparent; margin-top: 10px;" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(action) {
            document.getElementById('dealModal').style.display = 'block';
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').innerText = action === 'add' ? 'Add New Deal' : 'Edit Deal';
            document.getElementById('modalSubmit').innerText = action === 'add' ? 'Save Deal' : 'Update Deal';
            
            if(action === 'add') {
                document.getElementById('dealId').value = '';
                document.getElementById('dealName').value = '';
                document.getElementById('dealSize').value = 'Small';
                document.getElementById('dealPrice').value = '';
                document.getElementById('dealPersons').value = '1';
                document.getElementById('dealIngredients').value = '';
                document.getElementById('imageUrl').value = '';
            }
        }

        function closeModal() {
            document.getElementById('dealModal').style.display = 'none';
        }

        function editDeal(deal) {
            openModal('edit');
            document.getElementById('dealId').value = deal.id;
            document.getElementById('dealName').value = deal.name;
            document.getElementById('dealSize').value = deal.deal_size;
            document.getElementById('dealPrice').value = deal.price;
            document.getElementById('dealPersons').value = deal.persons;
            document.getElementById('dealIngredients').value = deal.ingredients;
            document.getElementById('imageUrl').value = deal.image_url;
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('dealModal')) closeModal();
        };
    </script>
</body>
</html>
