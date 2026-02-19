<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Handle category deletion
if (isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    
    // Check if category has products
    $check = $conn->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
    $check->execute([$category_id]);
    $productCount = $check->fetchColumn();
    
    if ($productCount > 0) {
        $_SESSION['error'] = "Cannot delete category. It has $productCount associated product(s).";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
        if ($stmt->execute([$category_id])) {
            $_SESSION['success'] = "Category deleted successfully";
        } else {
            $_SESSION['error'] = "Error deleting category";
        }
    }
    header("Location: categories.php");
    exit();
}

// Get categories
$search = $_GET['search'] ?? '';
$query = "SELECT c.*, COUNT(p.product_id) as product_count 
          FROM categories c 
          LEFT JOIN products p ON c.category_id = p.category_id";
$params = [];

if ($search) {
    $query .= " WHERE c.category_name LIKE ? OR c.description LIKE ?";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " GROUP BY c.category_id ORDER BY c.category_name";
$stmt = $conn->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll();

// Check for messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Categories | Elegance Luxe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        
        /* Sidebar Styles */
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
        
        /* Categories Header */
        .categories-header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        
        .search-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-box {
            flex: 1;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 45px 12px 20px;
            border: 2px solid #e9e1ff;
            border-radius: 10px;
            font-size: 16px;
            background: #fcfaff;
        }
        
        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9d7bd8;
        }
        
        .add-category-btn {
            background: linear-gradient(135deg, #9d7bd8 0%, #8a6bd6 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .add-category-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(157,123,216,0.3);
        }
        
        /* Categories Grid */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .category-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: 0.3s;
            position: relative;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .category-image {
            height: 200px;
            width: 100%;
            background: linear-gradient(135deg, #f5f0ff, #e9e1ff);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }
        
        .category-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: 0.3s;
        }
        
        .category-card:hover .category-image img {
            transform: scale(1.05);
        }
        
        .category-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.7));
            display: flex;
            align-items: flex-end;
            padding: 20px;
        }
        
        .category-overlay h3 {
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 0;
        }
        
        .category-details {
            padding: 25px;
        }
        
        .category-description {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .category-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .product-count {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #9d7bd8;
            font-weight: 600;
        }
        
        .category-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .status-active {
            background: #e7f7e7;
            color: #2e7d32;
        }
        
        .status-inactive {
            background: #ffebee;
            color: #d32f2f;
        }
        
        .category-actions {
            display: flex;
            gap: 10px;
        }
        
        .category-actions a {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            text-align: center;
            text-decoration: none;
            font-size: 14px;
        }
        
        .edit-btn {
            background: #2196f3;
            color: white;
        }
        
        .delete-btn {
            background: #ff6b6b;
            color: white;
        }
        
        .view-btn {
            background: #4caf50;
            color: white;
        }
        
        .category-actions a:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        /* Category Icons */
        .category-icon {
            font-size: 60px;
            color: #9d7bd8;
            opacity: 0.8;
        }
        
        /* Messages */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .empty-state i {
            font-size: 64px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #666;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #999;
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
        }
        
        @media (max-width: 768px) {
            .categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
            
            .search-filter {
                flex-direction: column;
            }
            
            .search-box, .add-category-btn {
                width: 100%;
            }
            
            .category-actions {
                flex-direction: column;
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
            <a href="categories.php" class="nav-item active">
                <i class="fas fa-list"></i>
                <span class="nav-text">Categories</span>
            </a>
            <a href="add_product.php" class="nav-item">
                <i class="fas fa-plus"></i>
                <span class="nav-text">Add Product</span>
            </a>
            <a href="add_category.php" class="nav-item">
                <i class="fas fa-folder-plus"></i>
                <span class="nav-text">Add Category</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="top-bar">
            <div class="page-title">
                <h1>Categories</h1>
                <p>Manage your product categories</p>
            </div>
            <button class="logout-btn" onclick="location.href='logout.php'">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
        
        <!-- Messages -->
        <?php if ($error): ?>
            <div class="error-message message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <!-- Categories Header -->
        <div class="categories-header">
            <form method="GET" class="search-filter">
                <div class="search-box">
                    <input type="text" name="search" placeholder="Search categories..." value="<?php echo htmlspecialchars($search); ?>">
                    <i class="fas fa-search"></i>
                </div>
                <button type="submit" class="add-category-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <a href="add_category.php" class="add-category-btn">
                    <i class="fas fa-plus"></i> Add Category
                </a>
            </form>
            
            <p style="color: #666; margin-top: 10px;">
                <?php echo count($categories); ?> category(ies) found
            </p>
        </div>
        
        <!-- Categories Grid -->
        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <h3>No categories found</h3>
                <p><?php echo $search ? 'Try changing your search term' : 'Add your first category to get started'; ?></p>
                <a href="add_category.php" class="add-category-btn" style="margin-top: 20px;">
                    <i class="fas fa-plus"></i> Add New Category
                </a>
            </div>
        <?php else: ?>
            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                    <?php
                    // Get icon based on category name
                    $icon = 'fas fa-tags';
                    $category_lower = strtolower($category['category_name']);
                    if (strpos($category_lower, 'jewel') !== false) {
                        $icon = 'fas fa-gem';
                    } elseif (strpos($category_lower, 'bag') !== false) {
                        $icon = 'fas fa-shopping-bag';
                    } elseif (strpos($category_lower, 'shoe') !== false) {
                        $icon = 'fas fa-shoe-prints';
                    } elseif (strpos($category_lower, 'cosmetic') !== false || strpos($category_lower, 'beauty') !== false) {
                        $icon = 'fas fa-spa';
                    }
                    ?>
                    
                    <div class="category-card">
                        <div class="category-image">
                            <?php if ($category['image_url']): ?>
                                <img src="../<?php echo htmlspecialchars($category['image_url']); ?>" alt="<?php echo htmlspecialchars($category['category_name']); ?>">
                            <?php else: ?>
                                <i class="<?php echo $icon; ?> category-icon"></i>
                            <?php endif; ?>
                            <div class="category-overlay">
                                <h3><?php echo htmlspecialchars($category['category_name']); ?></h3>
                            </div>
                        </div>
                        
                        <div class="category-details">
                            <p class="category-description">
                                <?php echo htmlspecialchars($category['description'] ?? 'No description provided.'); ?>
                            </p>
                            
                            <div class="category-stats">
                                <div class="product-count">
                                    <i class="fas fa-box"></i>
                                    <span><?php echo $category['product_count']; ?> products</span>
                                </div>
                                <div class="category-status <?php echo $category['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $category['is_active'] ? 'Active' : 'Inactive'; ?>
                                </div>
                            </div>
                            
                            <div class="category-actions">
                                <a href="edit_category.php?id=<?php echo $category['category_id']; ?>" class="edit-btn">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?delete=<?php echo $category['category_id']; ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this category?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                                <a href="view_category.php?id=<?php echo $category['category_id']; ?>" class="view-btn">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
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
    </script>
</body>
</html>