<?php
include 'includes/auth_check.php';
include 'includes/db_connect.php';

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = $_POST['product_id'] ?? null;
    
    // Values only needed for add/edit
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $category_id = $_POST['category_id'] ?? 0;
    $image_url = $_POST['image_url'] ?? '';

    // Handle Image Upload if file is provided
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $target_dir = "assets/img/products/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["product_image"]["name"], PATHINFO_EXTENSION);
        $file_name = time() . "_" . uniqid() . "." . $file_ext;
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        }
    }

    if ($action == 'add') {
        $variants_enabled = isset($_POST['use_variants']);
        $selected_variants = $_POST['variants'] ?? [];
        
        if ($variants_enabled && !empty($selected_variants)) {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, category_id, image_url) VALUES (?, ?, 0, ?, ?)");
            foreach ($selected_variants as $v_key => $v_label) {
                $v_price = $_POST['variant_prices'][$v_key] ?? $price;
                $v_name = "$name ($v_label)";
                $stmt->execute([$v_name, $v_price, $category_id, $image_url]);
            }
            $message = "Product with variants added successfully!";
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock, category_id, image_url) VALUES (?, ?, 0, ?, ?)");
            $stmt->execute([$name, $price, $category_id, $image_url]);
            $message = "Product added successfully!";
        }
    } elseif ($action == 'edit') {
        $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, category_id = ?, image_url = ? WHERE id = ?");
        $stmt->execute([$name, $price, $category_id, $image_url, $product_id]);
        $message = "Product updated successfully!";
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $message = "Product deleted!";
    }
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Antigravity RMS</title>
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
        .admin-table th { background: rgba(255, 255, 255, 0.05); color: var(--accent); }
        .product-thumb { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .btn-action { padding: 8px 12px; border-radius: 8px; border: none; cursor: pointer; margin-right: 5px; }
        .btn-edit { background: var(--accent); color: #fff; }
        .btn-delete { background: var(--red); color: #fff; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); backdrop-filter: blur(5px); }
        .modal-content { 
            background: var(--card-bg); 
            margin: 2% auto; 
            padding: 30px; 
            width: 550px; 
            border-radius: 20px; 
            border: 1px solid var(--border-color);
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: var(--text-muted); }
        .form-group input, .form-group select { width: 100%; padding: 12px; background: var(--input-bg); border: 1px solid var(--border-color); border-radius: 8px; color: #fff; }
        .submit-btn { width: 100%; padding: 12px; background: var(--accent); color: #fff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <main class="main-content">
            <header class="top-bar">
                <h1>Manage Products</h1>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <div class="search-bar" style="width: 300px; margin: 0;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="admin-product-search" placeholder="Search products...">
                    </div>
                    <button class="pay-btn" style="width: auto; padding: 10px 20px;" onclick="openModal('add')">Add New Product</button>
                    <a href="admin_deals.php" class="pay-btn" style="width: auto; padding: 10px 20px; text-decoration: none; background: var(--gold); color: #ffffffff;">
                        <i class="fas fa-fire-alt"></i> <span>Deals</span>
                    </a>
                </div>
            </header>

            <?php if ($message): ?>
                <div style="background: rgba(212, 175, 55, 0.1); color: var(--accent); padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid var(--accent);">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <section class="categories-section" style="margin-top: 20px;">
                <div class="categories-list" id="admin-category-list">
                    <button class="category-btn active" data-id="all">All Categories</button>
                    <?php foreach ($categories as $cat): ?>
                        <button class="category-btn" data-id="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></button>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="products-section" style="margin-top: 20px;">
                <div class="products-grid" id="admin-products-grid">
                    <!-- Products will be loaded here via AJAX -->
                     <div class="loader">Loading products...</div>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Add New Product</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="product_id" id="productId">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <div style="display: flex; gap: 10px;">
                        <select name="category_id" id="categoryId" style="flex: 1;">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="pay-btn" onclick="addNewCategory()" style="width: 50px; padding: 0; font-size: 1.2rem;">+</button>
                    </div>
                </div>
                <div class="form-group" id="variant-toggle-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" name="use_variants" id="useVariants" style="width: auto;" onchange="toggleVariantSection()"> 
                        Add Multiple Variants (Sizes)
                    </label>
                </div>

                <div id="variant-selection" style="display: none; background: rgba(255,255,255,0.05); padding: 15px; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(212, 175, 55, 0.2);">
                    <p style="font-size: 0.8rem; color: var(--accent); margin-bottom: 10px;">Select sizes and set individual prices:</p>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <?php 
                        $sizes = [
                            'S' => 'Small', 
                            'M' => 'Medium', 
                            'L' => 'Large', 
                            'XL' => 'Extra Large', 
                            'Half' => 'Half', 
                            'Full' => 'Full', 
                            'Quarter' => 'Quarter',
                            '6pcs' => '6 Pcs',
                            '12pcs' => '12 Pcs',
                            '2scoop' => '2 Scoop'
                        ];
                        foreach($sizes as $key => $label): ?>
                        <div style="background: rgba(0,0,0,0.2); padding: 8px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.05);">
                            <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; margin-bottom: 5px; cursor: pointer;">
                                <input type="checkbox" name="variants[<?php echo $key; ?>]" value="<?php echo $key; ?>" style="width: auto;" onchange="toggleVariantPrice('<?php echo $key; ?>')"> 
                                <?php echo $label; ?>
                            </label>
                            <input type="number" step="1" name="variant_prices[<?php echo $key; ?>]" id="price-<?php echo $key; ?>" 
                                   placeholder="Price (Rs)" style="padding: 5px; font-size: 12px; display: none; width: 100%; margin-top: 5px; background: #000;">
                        </div>
                        <?php endforeach; ?>
                    </div>

                </div>

                <div class="form-group" id="base-price-group">
                    <label>Base Price (Standard)</label>
                    <input type="number" step="0.01" name="price" id="price">
                </div>
                <div class="form-group">
                    <label>Image URL (or upload below)</label>
                    <input type="text" name="image_url" id="imageUrl">
                </div>
                <div class="form-group">
                    <label>Upload Image</label>
                    <input type="file" name="product_image" accept="image/*">
                </div>

                <button type="submit" class="submit-btn" id="modalSubmit">Save Product</button>
                <button type="button" class="submit-btn" style="background: transparent; margin-top: 10px;" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        const productsGrid = document.getElementById('admin-products-grid');
        const searchInput = document.getElementById('admin-product-search');
        const categoryButtons = document.querySelectorAll('#admin-category-list .category-btn');
        let currentCategoryId = 'all';

        function fetchProducts() {
            const query = searchInput.value;
            productsGrid.innerHTML = '<div class="loader">Searching...</div>';
            
            fetch(`ajax/fetch_products.php?search=${query}&category_id=${currentCategoryId}`)
                .then(res => res.json())
                .then(data => {
                    renderAdminProducts(data);
                })
                .catch(err => {
                    console.error('Error:', err);
                    productsGrid.innerHTML = '<div class="error">Failed to load products.</div>';
                });
        }

        function renderAdminProducts(products) {
            if (products.length === 0) {
                productsGrid.innerHTML = '<div class="no-items">No products found.</div>';
                return;
            }

            // Group products by base name (e.g., "Chicken Pizza")
            const grouped = {};
            products.forEach(p => {
                const match = p.name.match(/^(.*?)\s*(\(.*?\)|\[.*?\])$/);
                const baseName = match ? match[1].trim() : p.name;
                const variantName = match ? (match[2].replace(/[()\[\]]/g, '')) : "Standard";

                if (!grouped[baseName]) {
                    grouped[baseName] = {
                        name: baseName,
                        variants: [],
                        is_deal: p.is_deal || false // Check if it's a deal
                    };
                }
                grouped[baseName].variants.push({ ...p, variantLabel: variantName });
            });

            const placeholderImg = "assets/img/placeholder.png";
            
            productsGrid.innerHTML = Object.values(grouped).map((group, index) => {
                const firstVariant = group.variants[0];
                const displayImg = firstVariant.image_url || "https://img.freepik.com/free-photo/gourmet-pepperoni-pizza-with-fresh-ingredients-ready-eat-generated-by-ai_188544-38321.jpg";

                let actionButtons = '';
                if (group.is_deal) {
                    actionButtons = `
                        <div style="display: flex; gap: 8px;">
                            <a href="admin_deals.php" class="pay-btn" style="flex:1; padding: 10px; font-size: 0.9rem; border-radius: 10px; text-decoration: none;">Manage Deal</a>
                        </div>
                    `;
                } else {
                    actionButtons = `
                        <div style="display: flex; gap: 8px;">
                            <button class="pay-btn" id="edit-btn-${index}" onclick='editSelected(${index})' style="flex:1; padding: 10px; font-size: 0.9rem; border-radius: 10px;">Edit</button>
                            <button class="pay-btn" id="delete-btn-${index}" onclick='deleteSelected(${index})' style="flex:1; padding: 10px; font-size: 0.9rem; border-radius: 10px; background: #ff4757;">Delete</button>
                        </div>
                    `;
                }

                return `
                    <div class="product-card" id="admin-card-${index}" style="background: var(--dark-secondary); border-radius: 20px; padding: 20px; text-align: center; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                        <div style="width: 140px; height: 140px; margin: 0 auto 15px; overflow: hidden; border-radius: 50%; border: 3px solid var(--accent);">
                            <img src="${displayImg}" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        
                        <h3 class="product-name" style="color: #fff; font-size: 1.2rem; margin-bottom: 12px; height: 2.4em; overflow: hidden;">${group.name}</h3>
                        
                        <div class="variant-selector" style="display: flex; gap: 8px; justify-content: center; margin-bottom: 15px; flex-wrap: wrap;">
                            ${group.variants.map((v, vIdx) => `
                                <div class="variant-item">
                                    <input type="radio" name="admin-var-${index}" id="av-${index}-${vIdx}" 
                                           value='${JSON.stringify(v).replace(/'/g, "&apos;")}' 
                                           ${vIdx === 0 ? 'checked' : ''} 
                                           onchange="updateAdminCard(${index}, this)">
                                    <label class="variant-label" for="av-${index}-${vIdx}" style="min-width: 35px; padding: 5px 10px;">${v.variantLabel}</label>
                                </div>
                            `).join('')}
                        </div>

                        <p class="product-price" id="admin-price-${index}" style="color: #fff; font-size: 1.1rem; font-weight: 500; margin-bottom: 5px;">Rs. ${parseFloat(firstVariant.price).toFixed(2)}</p>
                        
                        ${actionButtons}
                    </div>
                `;
            }).join('');
        }

        window.updateAdminCard = (index, input) => {
            const variant = JSON.parse(input.value);
            document.getElementById(`admin-price-${index}`).innerText = `Rs. ${parseFloat(variant.price).toFixed(2)}`;
        };

        window.editSelected = (index) => {
            const selected = document.querySelector(`input[name="admin-var-${index}"]:checked`);
            if (selected) {
                const prod = JSON.parse(selected.value);
                editProduct(prod);
            }
        };

        window.deleteSelected = (index) => {
            const selected = document.querySelector(`input[name="admin-var-${index}"]:checked`);
            if (selected && confirm('Are you sure you want to delete this variant?')) {
                const prod = JSON.parse(selected.value);
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="product_id" value="${prod.id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        };

        // Category filtering logic
        categoryButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                categoryButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentCategoryId = btn.dataset.id;
                fetchProducts();
            });
        });

        searchInput.addEventListener('input', fetchProducts);
        
        // Initial load
        window.onload = fetchProducts;

        function openModal(action) {
            document.getElementById('productModal').style.display = 'block';
            document.getElementById('formAction').value = action;
            document.getElementById('modalTitle').innerText = action === 'add' ? 'Add New Product' : 'Edit Product';
            
            // Toggle variant section visibility based on action
            const variantToggle = document.getElementById('variant-toggle-group');
            const variantSection = document.getElementById('variant-selection');
            const basePriceGroup = document.getElementById('base-price-group');
            
            if(action === 'add') {
                variantToggle.style.display = 'block';
                document.getElementById('productId').value = '';
                document.getElementById('name').value = '';
                document.getElementById('price').value = '';
                document.getElementById('imageUrl').value = '';
                document.getElementById('modalSubmit').innerText = 'Add Product';
                
                // Reset variants
                document.getElementById('useVariants').checked = false;
                variantSection.style.display = 'none';
                basePriceGroup.style.display = 'block';
                document.querySelectorAll('#variant-selection input[type="checkbox"]').forEach(cb => cb.checked = false);
                document.querySelectorAll('#variant-selection input[type="number"]').forEach(ni => ni.style.display = 'none');
                filterVisibleVariants(); // Filter for add mode
            } else {
                variantToggle.style.display = 'block'; // Keep it visible in edit too as per user request
                variantSection.style.display = 'none';
                basePriceGroup.style.display = 'block';
                document.getElementById('modalSubmit').innerText = 'Update Product';
                // Reset variant checkboxes in case they were checked in add mode
                document.getElementById('useVariants').checked = false;
                document.querySelectorAll('#variant-selection input[type="checkbox"]').forEach(cb => cb.checked = false);
                document.querySelectorAll('#variant-selection input[type="number"]').forEach(ni => ni.style.display = 'none');
            }
        }

        function closeModal() { document.getElementById('productModal').style.display = 'none'; }

        function toggleVariantSection() {
            const isChecked = document.getElementById('useVariants').checked;
            document.getElementById('variant-selection').style.display = isChecked ? 'block' : 'none';
            document.getElementById('base-price-group').style.display = isChecked ? 'none' : 'block';
            
            // Require price if not using variants, otherwise not required for base
            document.getElementById('price').required = !isChecked;
        }

        function toggleVariantPrice(key) {
            const cb = document.querySelector(`input[name="variants[${key}]"]`);
            const priceInput = document.getElementById(`price-${key}`);
            priceInput.style.display = cb.checked ? 'block' : 'none';
            priceInput.required = cb.checked;
        }

        function editProduct(prod) {
            openModal('edit');
            document.getElementById('productId').value = prod.id;
            document.getElementById('name').value = prod.name;
            document.getElementById('price').value = prod.price;
            document.getElementById('categoryId').value = prod.category_id;
            document.getElementById('imageUrl').value = prod.image_url;
            filterVisibleVariants(); // Filter when editing
        }

        function filterVisibleVariants() {
            const categorySelect = document.getElementById('categoryId');
            const selectedCategoryText = categorySelect.options[categorySelect.selectedIndex].text.toUpperCase();
            
            const allVariants = document.querySelectorAll('#variant-selection > div > div');
            
            allVariants.forEach(variantDiv => {
                const label = variantDiv.querySelector('label').innerText.trim();
                
                // Default visibility
                let visible = true;
                
                if (label.includes('6 Pcs') || label.includes('12 Pcs')) {
                    visible = selectedCategoryText.includes('SIDE ORDER');
                } else if (label.includes('2 Scoop')) {
                    visible = selectedCategoryText.includes('ICE CREAM');
                }
                
                variantDiv.style.display = visible ? 'block' : 'none';
                
                // If hiding, also uncheck
                if (!visible) {
                    const cb = variantDiv.querySelector('input[type="checkbox"]');
                    cb.checked = false;
                    toggleVariantPrice(cb.value);
                }
            });
        }

        document.getElementById('categoryId').addEventListener('change', filterVisibleVariants);
        document.getElementById('useVariants').addEventListener('change', filterVisibleVariants);

        function addNewCategory() {
            const name = prompt("Enter new category name:");
            if (!name) return;
            
            const group = prompt("Enter Report Group (FAST FOOD, PAKISTANI KITCHEN, B.B.Q, TANDOOR, COLD KITCHEN, HOT KITCHEN, DEALS):", "FAST FOOD");
            if (!group) return;

            if (name) {
                fetch('ajax/add_category.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ name: name, report_group: group.toUpperCase() })
                })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        const select = document.getElementById('categoryId');
                        const option = new Option(data.name, data.id);
                        select.add(option, undefined);
                        select.value = data.id;
                        alert('Category added!');
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
    </script>
</body>
</html>
