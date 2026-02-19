<?php
session_start();

// Redirect to login if not authenticated
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'elegance_luxe';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get admin info with fallback
$admin_id = $_SESSION['admin_id'];
try {
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    // If query fails, use default values
    $admin = [
        'email' => $_SESSION['admin_email'] ?? 'admin@eleganceluxe.com',
        'fullname' => 'Administrator'
    ];
}

// Initialize stats array
$stats = [
    'total_products' => 0,
    'total_orders' => 0,
    'total_customers' => 0,
    'total_revenue' => 0
];

// Get statistics with error handling
try {
    // Check if products table exists
    $check = $conn->query("SHOW TABLES LIKE 'products'");
    if ($check->rowCount() > 0) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM products");
        $stats['total_products'] = $stmt->fetch()['count'];
    }
} catch(Exception $e) {
    // Table doesn't exist yet
}

try {
    // Check if orders table exists
    $check = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($check->rowCount() > 0) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM orders");
        $stats['total_orders'] = $stmt->fetch()['count'];
        
        // Get revenue
        $stmt = $conn->query("SELECT SUM(total_amount) as revenue FROM orders WHERE status = 'delivered' OR status = 'shipped'");
        $revenue = $stmt->fetch()['revenue'];
        $stats['total_revenue'] = $revenue ? $revenue : 0;
    }
} catch(Exception $e) {
    // Table doesn't exist yet
}

try {
    // Check if customers table exists
    $check = $conn->query("SHOW TABLES LIKE 'customers'");
    if ($check->rowCount() > 0) {
        $stmt = $conn->query("SELECT COUNT(*) as count FROM customers");
        $stats['total_customers'] = $stmt->fetch()['count'];
    }
} catch(Exception $e) {
    // Table doesn't exist yet
}

// Get recent orders
$recent_orders = [];
try {
    $check = $conn->query("SHOW TABLES LIKE 'orders'");
    if ($check->rowCount() > 0) {
        $stmt = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
        $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(Exception $e) {
    // Table doesn't exist yet
}

// Get recent products
$recent_products = [];
try {
    $check = $conn->query("SHOW TABLES LIKE 'products'");
    if ($check->rowCount() > 0) {
        $stmt = $conn->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
        $recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(Exception $e) {
    // Table doesn't exist yet
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Elegance Luxe Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #9d7bd8;
            --primary-light: #f5f0ff;
            --primary-dark: #7a5bd6;
            --secondary: #6b5b95;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
        }

        body {
            background: var(--primary-light);
            color: var(--dark);
            display: flex;
            min-height: 50vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 0 20px 30px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .brand-logo {
            font-size: 36px;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #ffffff, #f0e6ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 300;
            letter-spacing: 2px;
        }

        .brand-title {
            font-size: 20px;
            font-weight: 300;
            letter-spacing: 1px;
            opacity: 0.9;
        }

        .admin-profile {
            padding: 0px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .admin-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 24px;
        }

        .admin-name {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .admin-email {
            font-size: 12px;
            opacity: 0.8;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            list-style: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left-color: #f0e6ff;
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-left-color: white;
        }

        .nav-icon {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .logout-link {
            margin-top: 20px;
            padding: 15px 25px;
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: all 0.3s ease;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logout-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        /* Top Bar */
        .top-bar {
            background: var(--white);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title h1 {
            font-size: 28px;
            color: var(--primary-dark);
            margin-bottom: 5px;
        }

        .page-title p {
            color: var(--secondary);
            font-size: 14px;
        }

        .top-bar-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .notification-btn {
            position: relative;
            background: none;
            border: none;
            font-size: 22px;
            color: var(--primary);
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .notification-btn:hover {
            background: var(--primary-light);
        }

        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: var(--danger);
            color: white;
            font-size: 10px;
            padding: 2px 5px;
            border-radius: 10px;
            min-width: 16px;
            text-align: center;
        }

        .date-display {
            color: var(--secondary);
            font-size: 14px;
            padding: 8px 15px;
            background: var(--light);
            border-radius: 8px;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: var(--white);
            border-radius: 12px;
            padding: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--primary-light);
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(157, 123, 216, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
            background: var(--primary);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            margin-bottom: 15px;
            color: white;
        }

        .stat-icon.orders { background: linear-gradient(135deg, var(--primary), #b19cd9); }
        .stat-icon.products { background: linear-gradient(135deg, var(--success), #66bb6a); }
        .stat-icon.customers { background: linear-gradient(135deg, var(--warning), #ffb74d); }
        .stat-icon.revenue { background: linear-gradient(135deg, #2196f3, #42a5f5); }

        .stat-info h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 3px;
        }

        .stat-info p {
            color: var(--secondary);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-trend {
            font-size: 11px;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-trend.positive { color: var(--success); }
        .stat-trend.negative { color: var(--danger); }

        /* Tables */
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary-light);
        }

        .card-title {
            font-size: 18px;
            color: var(--primary-dark);
            font-weight: 600;
        }

        .card-action {
            color: var(--primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .card-action:hover {
            text-decoration: underline;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px 15px;
            background: var(--primary-light);
            color: var(--primary-dark);
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--primary-light);
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid var(--primary-light);
            color: var(--dark);
        }

        .table tr:hover {
            background: var(--primary-light);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .action-card {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-decoration: none;
            color: var(--dark);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .action-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(157, 123, 216, 0.15);
        }

        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 24px;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .action-card:hover .action-icon {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
        }

        .action-title {
            font-size: 16px;
            color: var(--primary-dark);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .action-description {
            color: var(--secondary);
            font-size: 14px;
            line-height: 1.5;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            color: var(--secondary);
            font-size: 14px;
            border-top: 1px solid var(--primary-light);
            margin-top: 50px;
        }

        /* Responsive */
        @media (max-width: 992px) {
    .sidebar {
        width: 220px;
    }

    .main-content {
        margin-left: 0;
        width: 100%;
    }
}
        

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .top-bar {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }

        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
        }

        /* Setup Banner */
        .setup-banner {
            background: linear-gradient(135deg, #9d7bd8, #8a6bd6);
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(157, 123, 216, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(157, 123, 216, 0); }
            100% { box-shadow: 0 0 0 0 rgba(157, 123, 216, 0); }
        }

        .setup-btn {
            background: white;
            color: #9d7bd8;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">EL</div>
            <div class="brand-title">Elegance Luxe</div>
        </div>

        <div class="admin-profile">
            <div class="admin-avatar">
                <?php 
                $initial = strtoupper(substr($admin['fullname'] ?? 'A', 0, 1));
                echo $initial;
                ?>
            </div>
            <div class="admin-name"><?php echo htmlspecialchars($admin['fullname'] ?? 'Administrator'); ?></div>
            <div class="admin-email"><?php echo htmlspecialchars($admin['email']); ?></div>
        </div>

        <nav class="nav-menu">
            <ul>
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <i class="fas fa-home nav-icon"></i>
                        <span>Dashboard</span>
style="margin-left: auto; background: var(--primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px;">
                            <?php echo $stats['total_products']; ?>
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="orders.php" class="nav-link">
                        <i class="fas fa-shopping-cart nav-icon"></i>
                        <span>Orders</span>
                        <span style="margin-left: auto; background: var(--primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px;">
                            <?php echo $stats['total_orders']; ?>
                        </span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="customers.php" class="nav-link">
                        <i class="fas fa-users nav-icon"></i>
                        <span>Customers</span>
                        <span style="margin-left: auto; background: var(--primary); color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px;">
                            <?php echo $stats['total_customers']; ?>
                        </span>
                    </a>
                </li>
            </ul>
        </nav>

        <a href="?logout=true" class="logout-link">
            <i class="fas fa-sign-out-alt nav-icon"></i>
            <span>Logout</span>
        </a>
    </aside>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Setup Banner (shown if no data exists) -->
        <?php if ($stats['total_products'] == 0 && $stats['total_orders'] == 0): ?>
        <div class="setup-banner">
            <div>
                <strong>🚀 Welcome to Elegance Luxe!</strong>
                <p style="margin-top: 5px; font-size: 14px; opacity: 0.9;">
                    Setup your database with sample data to get started.
                </p>
            </div>
            <a href="fix_database.php" class="setup-btn">
                <i class="fas fa-bolt"></i> Setup Database
            </a>
        </div>
        <?php endif; ?>

        <!-- Top Bar -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Dashboard</h1>
                <p>Welcome back, <?php echo htmlspecialchars($admin['fullname'] ?? 'Administrator'); ?>!</p>
            </div>
            
            <div class="top-bar-actions">
                <div class="date-display">
                    <i class="far fa-calendar-alt"></i>
                    <?php echo date('F d, Y'); ?>
                </div>
                <button class="notification-btn">
                    <i class="far fa-bell"></i>
                    <span class="notification-badge">3</span>
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon orders">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_orders']); ?></h3>
                    <p>Total Orders</p>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i> 12% from last month
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon products">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_products']); ?></h3>
                    <p>Total Products</p>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i> 5 new this week
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon customers">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_customers']); ?></h3>
                    <p>Total Customers</p>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i> 8% from last month
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon revenue">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <h3>$<?php echo number_format($stats['total_revenue'], 2); ?></h3>
                    <p>Total Revenue</p>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i> 15% from last month
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders & Products -->
        <div class="content-grid">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Orders</h3>
                    <a href="orders.php" class="card-action">View All</a>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_orders)): ?>
                            <?php foreach($recent_orders as $order): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($order['order_number'] ?? 'ORD-' . $order['id']); ?></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?? 'Customer'); ?></td>
                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 30px; color: var(--secondary);">
                                    <i class="fas fa-inbox" style="font-size: 36px; margin-bottom: 10px; display: block; color: var(--primary-light);"></i>
                                    No orders yet
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent Products</h3>
                    <a href="products.php" class="card-action">View All</a>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recent_products)): ?>
                            <?php foreach($recent_products as $product): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?></td>
                                <td>$<?php echo number_format($product['price'], 2); ?></td>
                                <td>
                                    <?php if ($product['stock_quantity'] > 0): ?>
                                        <span style="color: var(--success);"><?php echo $product['stock_quantity']; ?> in stock</span>
                                    <?php else: ?>
                                        <span style="color: var(--danger);">Out of stock</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 30px; color: var(--secondary);">
                                    <i class="fas fa-box-open" style="font-size: 36px; margin-bottom: 10px; display: block; color: var(--primary-light);"></i>
                                    No products yet
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="add_product.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus"></i>
                </div>
                <h4 class="action-title">Add Product</h4>
                <p class="action-description">Add new product to your store</p>
            </a>

            <a href="orders.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h4 class="action-title">Manage Orders</h4>
                <p class="action-description">Process customer orders</p>
            </a>

            <a href="customers.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h4 class="action-title">View Customers</h4>
                <p class="action-description">Manage customer database</p>
            </a>

            <a href="reports.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <h4 class="action-title">View Reports</h4>
                <p class="action-description">Sales analytics & insights</p>
            </a>
        </div>

        <!-- Footer -->
        <footer class="footer">
            &copy; <?php echo date('Y'); ?> Elegance Luxe Admin All rights reserved.
            <div style="margin-top: 10px; font-size: 12px; color: var(--secondary);">
                Last login: <?php echo date('F d, Y h:i A'); ?>
            </div>
        </footer>
    </div>

    <script>
        // Notification click
        document.querySelector('.notification-btn').addEventListener('click', function() {
            alert('You have 0 new notifications');
        });

        // Mobile sidebar toggle
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('active');
        }

        // Add click outside to close sidebar on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            if (window.innerWidth <= 992 &&
                !sidebar.contains(event.target) &&
                sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
            }
        });
    </script>
</body>
</html>