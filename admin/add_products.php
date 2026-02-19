<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Get categories for dropdown
$categories = $conn->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = trim($_POST['product_name']);
    $sku = trim($_POST['sku']);
    $description = trim($_POST['description']);
    $price = $_POST['price'];
    $cost_price = $_POST['cost_price'] ?? 0;
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = $_POST['category_id'] ?: null;
    $weight = $_POST['weight'] ?? null;
    $dimensions = $_POST['dimensions'] ?? null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 1;

    // Validate
    if (empty($product_name) || empty($price) || empty($stock_quantity)) {
        $error = "Product name, price, and stock quantity are required";
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = "Price must be a positive number";
    } elseif (!is_numeric($stock_quantity) || $stock_quantity < 0) {
        $error = "Stock quantity must be 0 or greater";
    } else {
        // Check if SKU exists
        if ($sku) {
            $check = $conn->prepare("SELECT product_id FROM products WHERE sku = ?");
            $check->execute([$sku]);
            if ($check->rowCount() > 0) {
                $error = "SKU already exists";
            }
        }

        if (!$error) {
            // Handle image upload
            $image_url = null;
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $file_type = $_FILES['product_image']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    $upload_dir = '../uploads/products/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                    $filename = uniqid() . '_' . time() . '.' . $extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['product_image']['tmp_name'], $filepath)) {
                        $image_url = 'uploads/products/' . $filename;
                    }
                }
            }

            // Insert product
            $stmt = $conn->prepare("
                INSERT INTO products (
                    product_name, sku, description, price, cost_price, 
                    stock_quantity, category_id, image_url, weight, 
                    dimensions, is_featured, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            try {
                $stmt->execute([
                    $product_name, $sku, $description, $price, $cost_price,
                    $stock_quantity, $category_id, $image_url, $weight,
                    $dimensions, $is_featured, $is_active
                ]);
                
                $product_id = $conn->lastInsertId();
                $success = "Product added successfully! <a href='view_product.php?id=$product_id'>View Product</a>";
                
                // Clear form
                $_POST = [];
                
            } catch (PDOException $e) {
                $error = "Error adding product: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product | Elegance Luxe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/quill@2.0.0/dist/quill.snow.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }
        
        body {
            background: #f5f7fa;
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #9d7bd8 0%, #8a6bd6 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-logo {
            font-size: 32px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #fff, #f0e6ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 300;
            letter-spacing: 2px;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            transition: 0.3s;
            border-left: 4px solid transparent;
        }
        
        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: white;
            color: white;
        }
        
        .nav-item i {
            width: 25px;
            margin-right: 15px;
            font-size: 18px;
        }
        
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }
        
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .page-title h1 {
            color: #333;
            font-size: 28px;
            font-weight: 600;
        }
        
        .page-title p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .logout-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: 0.3s;
        }
        
        .logout-btn:hover {
            background: #ff5252;
        }
        
        /* Form Styles */
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .form-message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error-message {
            background: #ffe6e6;
            color: #d46a6a;
            border-left: 4px solid #d46a6a;
        }
        
        .success-message {
            background: #e6ffed;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        
        .form-group label.required:after {
            content: ' *';
            color: #ff6b6b;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9e1ff;
            border-radius: 10px;
            font-size: 16px;
            transition: 0.3s;
            background: #fcfaff;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #9d7bd8;
            box-shadow: 0 0 0 3px rgba(157,123,216,0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        .form-check {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .form-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .form-check label {
            cursor: pointer;
            color: #555;
            font-weight: 500;
        }
        
        .image-upload {
            border: 2px dashed #e9e1ff;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background: #fcfaff;
            cursor: pointer;
            transition: 0.3s;
        }
        
        .image-upload:hover {
            border-color: #9d7bd8;
            background: #f9f5ff;
        }
        
        .image-upload i {
            font-size: 48px;
            color: #9d7bd8;
            margin-bottom: 15px;
        }
        
        .image-upload input[type="file"] {
            display: none;
        }
        
        .image-preview {
            margin-top: 15px;
            display: none;
        }
        
        .image-preview img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            object-fit: cover;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #9d7bd8 0%, #8a6bd6 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .description-editor {
            height: 200px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 1024px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .nav-text, .sidebar-header h2 {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .nav-item {
                justify-content: center;
                padding: 15px;
            }
            
            .nav-item i {
                margin-right: 0;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">EL</div>
            <h2>Elegance Luxe</h2>
        </div>
        
        <div class="nav-menu">
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-home"></i>
                <span class="nav-text">Dashboard</span>
            </a>
            <a href="products.php" class="nav-item">
                <i class="fas fa-box"></i>
                <span class="nav-text">Products</span>
            </a>
            <a href="add_product.php" class="nav-item active">
                <i class="fas fa-plus"></i>
                <span class="nav-text">Add Product</span>
            </a>
            <a href="categories.php" class="nav-item">
                <i class="fas fa-list"></i>
                <span class="nav-text">Categories</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Add New Product</h1>
                <p>Add a new product to your inventory</p>
            </div>
            <button class="logout-btn" onclick="location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
        
        <div class="form-container">
            <?php if ($error): ?>
                <div class="error-message form-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message form-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="productForm">
                <div class="form-grid">
                    <!-- Left Column -->
                    <div>
                        <div class="form-group">
                            <label for="product_name" class="required">Product Name</label>
                            <input type="text" id="product_name" name="product_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['product_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="sku">SKU (Stock Keeping Unit)</label>
                            <input type="text" id="sku" name="sku" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['sku'] ?? ''); ?>" 
                                   placeholder="e.g., PROD-001">
                        </div>
                        
                        <div class="form-group">
                            <label for="category_id">Category</label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['category_id']; ?>" 
                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="price" class="required">Price ($)</label>
                            <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" 
                                   value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="cost_price">Cost Price ($)</label>
                            <input type="number" id="cost_price" name="cost_price" class="form-control" step="0.01" min="0" 
                                   value="<?php echo htmlspecialchars($_POST['cost_price'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <!-- Right Column -->
                    <div>
                        <div class="form-group">
                            <label for="stock_quantity" class="required">Stock Quantity</label>
                            <input type="number" id="stock_quantity" name="stock_quantity" class="form-control" min="0" 
                                   value="<?php echo htmlspecialchars($_POST['stock_quantity'] ?? '0'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="weight">Weight (kg)</label>
                            <input type="number" id="weight" name="weight" class="form-control" step="0.01" min="0" 
                                   value="<?php echo htmlspecialchars($_POST['weight'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="dimensions">Dimensions (L x W x H)</label>
                            <input type="text" id="dimensions" name="dimensions" class="form-control" 
                                   value="<?php echo htmlspecialchars($_POST['dimensions'] ?? ''); ?>" 
                                   placeholder="e.g., 10x5x3 cm">
                        </div>
                        
                        <div class="form-group">
                            <label>Product Image</label>
                            <div class="image-upload" onclick="document.getElementById('product_image').click()">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload product image</p>
                                <p style="font-size: 12px; color: #666; margin-top: 5px;">JPEG, PNG, GIF, WebP (Max 5MB)</p>
                                <input type="file" id="product_image" name="product_image" accept="image/*" onchange="previewImage(event)">
                            </div>
                            <div class="image-preview" id="imagePreview">
                                <img id="previewImage" src="#" alt="Preview">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Full Width Fields -->
                <div class="form-group">
                    <label for="description" class="required">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" 
                              required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
                
                <!-- Checkboxes -->
                <div class="form-check">
                    <input type="checkbox" id="is_featured" name="is_featured" value="1" 
                           <?php echo isset($_POST['is_featured']) ? 'checked' : ''; ?>>
                    <label for="is_featured">Feature this product</label>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="is_active" name="is_active" value="1" 
                           <?php echo !isset($_POST['is_active']) || $_POST['is_active'] ? 'checked' : ''; ?>>
                    <label for="is_active">Product is active</label>
                </div>
                
                <!-- Form Actions -->
                <div class="form-actions">
                    <a href="products.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/quill@2.0.0/dist/quill.js"></script>
    <script>
        // Set active nav item
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.nav-item').forEach(item => {
                const href = item.getAttribute('href');
                if (href === currentPage) {
                    item.classList.add('active');
                }
            });
        });
        
        // Image preview
        function previewImage(event) {
            const input = event.target;
            const preview = document.getElementById('previewImage');
            const previewContainer = document.getElementById('imagePreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    previewContainer.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.style.display = 'none';
                preview.src = '#';
            }
        }
        
        // Form validation
        document.getElementById('productForm').addEventListener('submit', function(e) {
            const price = document.getElementById('price').value;
            const stock = document.getElementById('stock_quantity').value;
            const description = document.getElementById('description').value;
            
            if (price <= 0) {
                e.preventDefault();
                alert('Price must be greater than 0');
                document.getElementById('price').focus();
                return false;
            }
            
            if (stock < 0) {
                e.preventDefault();
                alert('Stock quantity cannot be negative');
                document.getElementById('stock_quantity').focus();
                return false;
            }
            
            if (description.trim().length < 10) {
                e.preventDefault();
                alert('Description must be at least 10 characters long');
                document.getElementById('description').focus();
                return false;
            }
            
            // File size validation
            const fileInput = document.getElementById('product_image');
            if (fileInput.files[0]) {
                const fileSize = fileInput.files[0].size / 1024 / 1024; // in MB
                if (fileSize > 5) {
                    e.preventDefault();
                    alert('File size must be less than 5MB');
                    return false;
                }
            }
            
            return true;
        });
        
        // Auto-generate SKU
        document.getElementById('product_name').addEventListener('blur', function() {
            const skuInput = document.getElementById('sku');
            if (!skuInput.value) {
                const productName = this.value.toLowerCase().replace(/[^a-z0-9]/g, '-');
                const randomNum = Math.floor(Math.random() * 1000);
                skuInput.value = productName.substring(0, 20) + '-' + randomNum;
            }
        });
    </script>
</body>
</html>