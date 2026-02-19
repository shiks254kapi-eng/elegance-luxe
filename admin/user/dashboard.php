<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get user statistics
$orders_stmt = $conn->prepare(
    "SELECT COUNT(*) as order_count, 
           SUM(total_amount) as total_spent,
           MAX(created_at) as last_order_date
    FROM orders 
    WHERE customer_email = ?"
);
$orders_stmt->execute([$user['email']]);
$order_stats = $orders_stmt->fetch(PDO::FETCH_ASSOC);
$order_stats['order_count'] = $order_stats['order_count'] ?? 0;
$order_stats['total_spent'] = $order_stats['total_spent'] ?? 0.00;

// Get recent orders
$recent_orders_stmt = $conn->prepare(
    "SELECT * FROM orders 
    WHERE customer_email = ?
    ORDER BY created_at DESC 
    LIMIT 5"
);
$recent_orders_stmt->execute([$user['email']]);
$recent_orders = $recent_orders_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get wishlist count
$wishlist_stmt = $conn->prepare("SELECT COUNT(*) as wishlist_count FROM user_wishlist WHERE user_id = ?");
$wishlist_stmt->execute([$user_id]);
$wishlist_count = $wishlist_stmt->fetch()['wishlist_count'] ?? 0;

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    setcookie('remember_token', '', time() - 3600, '/');
    setcookie('user_id', '', time() - 3600, '/');
    header("Location: login.php?logout=success");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | Elegance Luxe</title>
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
            --info: #2196f3;
            --white: #ffffff;
            --light: #f8f9fa;
            --dark: #343a40;
            --text: #333333;
            --text-light: #666666;
            --border: #e9e1ff;
        }

        body {
            background: var(--primary-light);
            color: var(--text);
            min-height: 100vh;
        }

        /* Header */
        .user-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: white;
        }

        .logo-icon {
            font-size: 28px;
            font-weight: 300;
            letter-spacing: 2px;
        }

        .logo-text {
            font-size: 20px;
            font-weight: 300;
        }

        .user-nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        .nav-link {
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link:hover {
            color: white;
            transform: translateY(-2px);
        }

        .nav-link.active {
            color: white;
            position: relative;
        }

        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 2px;
            background: white;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            cursor: pointer;
            position: relative;
        }

        .user-menu {
            position: absolute;
            top: 50px;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            min-width: 200px;
            display: none;
            z-index: 1001;
            overflow: hidden;
        }

        .user-menu.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .user-menu-item {
            padding: 12px 20px;
            color: var(--text);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--light);
        }

        .user-menu-item:hover { background: var(--primary-light); color: var(--primary); }
        .user-menu-item:last-child { border-bottom: none; color: var(--danger); }

        /* Main Container */
        .dashboard-container { max-width: 1200px; margin: 0 auto; padding: 30px 20px; }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, var(--primary-light), #e6d7ff);
            border-radius: 20px; padding: 40px; margin-bottom: 30px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 10px 30px rgba(157, 123, 216, 0.15);
        }

        .welcome-text h1 { color: var(--primary-dark); font-size: 32px; margin-bottom: 10px; }
        .welcome-text p { color: var(--secondary); font-size: 16px; opacity: 0.9; }

        .welcome-stats { display: flex; gap: 30px; }
        .stat-item { text-align: center; }
        .stat-number { font-size: 28px; font-weight: 700; color: var(--primary-dark); display: block; }
        .stat-label { font-size: 14px; color: var(--secondary); text-transform: uppercase; letter-spacing: 1px; }

        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-bottom: 40px; }
        .quick-actions, .stat-card, .recent-orders { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }

        .section-title { font-size: 20px; color: var(--primary-dark); margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid var(--primary-light); display: flex; align-items: center; gap: 10px; }
        .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 15px; }
        .action-card { background: var(--light); border-radius: 10px; padding: 20px; text-align: center; text-decoration: none; color: var(--text); transition: all 0.3s ease; border: 2px solid transparent; }
        .action-card:hover { background: white; border-color: var(--primary); transform: translateY(-5px); box-shadow: 0 10px 25px rgba(157, 123, 216, 0.15); }
        .action-icon { width: 50px; height: 50px; border-radius: 50%; background: var(--primary-light); display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-size: 20px; color: var(--primary); }
        .action-title { font-size: 14px; font-weight: 500; color: var(--primary-dark); }

        .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; }
        .stat-card { display: flex; align-items: center; gap: 20px; }
        .stat-icon { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; }
        .stat-icon.orders { background: linear-gradient(135deg, var(--primary), #b19cd9); }
        .stat-icon.spent { background: linear-gradient(135deg, var(--success), #66bb6a); }
        .stat-icon.wishlist { background: linear-gradient(135deg, var(--warning), #ffb74d); }
        .stat-icon.member { background: linear-gradient(135deg, var(--info), #42a5f5); }

        .stat-content h3 { font-size: 20px; color: var(--dark); margin-bottom: 5px; }
        .stat-content p { color: var(--text-light); font-size: 14px; }

        .recent-orders table { width: 100%; border-collapse: collapse; }
        .recent-orders th, .recent-orders td { padding: 12px; border-bottom: 1px solid var(--border); text-align: left; }
        .order-status { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-processing { background: #cce5ff; color: #004085; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .user-footer { text-align: center; padding: 30px 20px; color: var(--text-light); font-size: 14px; border-top: 1px solid var(--border); margin-top: 50px; }

        @media (max-width: 768px) {
            .header-container { flex-direction: column; gap: 20px; }
            .user-nav { width: 100%; justify-content: space-between; }
            .welcome-section { flex-direction: column; gap: 30px; text-align: center; }
            .welcome-stats { width: 100%; justify-content: center; }
            .dashboard-grid { grid-template-columns: 1fr; }
            .action-grid { grid-template-columns: repeat(2, 1fr); }
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
        }

    </style>
</head>
<body>
    <!-- Header -->
    <header class="user-header">
        <div class="header-container">
            <a href="dashboard.php" class="logo">
                <div class="logo-icon">EL</div>
                <div class="logo-text">Elegance Luxe</div>
            </a>

            <nav class="user-nav">
                <a href="dashboard.php" class="nav-link active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="orders.php" class="nav-link">
                    <i class="fas fa-shopping-bag"></i>
                    <span>Orders</span>
                </a>
                <a href="wishlist.php" class="nav-link">
                    <i class="fas fa-heart"></i>
                    <span>Wishlist</span>
                    <?php if ($wishlist_count > 0): ?>
                        <span style="background: white; color: var(--primary); padding: 2px 8px; border-radius: 10px; font-size: 12px;">
                            <?php echo $wishlist_count; ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </a>
                
                <div class="user-avatar" id="userAvatar">
                    <?php 
                    $initial = strtoupper(substr($user['full_name'], 0, 1));
                    echo $initial;
                    ?>
                    <div class="user-menu" id="userMenu">
                        <div style="padding: 15px 20px; background: var(--primary-light);">
                            <div style="font-weight: 600; color: var(--primary-dark);">
                                <?php echo htmlspecialchars($user['full_name']); ?>
                            </div>
                            <div style="font-size: 13px; color: var(--secondary);">
                                <?php echo htmlspecialchars($user['email']); ?>
                            </div>
                        </div>
                        <a href="profile.php" class="user-menu-item">
                            <i class="fas fa-user"></i>
                            My Profile
                        </a>
                        <a href="settings.php" class="user-menu-item">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                        <a href="help.php" class="user-menu-item">
                            <i class="fas fa-question-circle"></i>
                            Help & Support
                        </a>
                        <a href="?logout=true" class="user-menu-item">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="dashboard-container">
        <!-- Welcome Section -->
        <section class="welcome-section">
            <div class="welcome-text">
                <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?>! 👋</h1>
                <p>Here's what's happening with your account today.</p>
            </div>
            <div class="welcome-stats">
                <div class="stat-item">
                    <span class="stat-number">#<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></span>
                    <span class="stat-label">Member Since</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                    <span class="stat-label">Join Date</span>
                </div>
            </div>
        </section>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Quick Actions -->
            <section class="quick-actions">
                <h2 class="section-title">
                    <i class="fas fa-bolt"></i>
                    Quick Actions
                </h2>
                <div class="action-grid">
                    <a href="shop.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="action-title">Shop Now</div>
                    </a>
                    <a href="orders.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="action-title">View Orders</div>
                    </a>
                    <a href="wishlist.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <div class="action-title">Wishlist</div>
                    </a>
                    <a href="profile.php" class="action-card">
                        <div class="action-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="action-title">Profile</div>
                    </a>
                </div>
            </section>

            <!-- Statistics -->
            <section class="stat-card">
                <h2 class="section-title"><i class="fas fa-chart-line"></i> Account Statistics</h2>
                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-icon orders"><i class="fas fa-box"></i></div>
                        <div class="stat-content">
                            <h3><?php echo number_format($order_stats['order_count']); ?></h3>
                            <p>Orders Placed</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon spent"><i class="fas fa-dollar-sign"></i></div>
                        <div class="stat-content">
                            <h3>$<?php echo number_format($order_stats['total_spent'], 2); ?></h3>
                            <p>Total Spent</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon wishlist"><i class="fas fa-heart"></i></div>
                        <div class="stat-content">
                            <h3><?php echo number_format($wishlist_count); ?></h3>
                            <p>Wishlist Items</p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon member"><i class="fas fa-user-check"></i></div>
                        <div class="stat-content">
                            <h3><?php echo htmlspecialchars($user['membership_level'] ?? 'Member'); ?></h3>
                            <p>Membership Level</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recent Orders -->
            <section class="recent-orders">
                <h2 class="section-title"><i class="fas fa-clock"></i> Recent Orders</h2>
                <div class="table-container">
                    <?php if (empty($recent_orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No recent orders</h3>
                            <p>Looks like you haven't placed any orders yet.</p>
                        </div>
                    <?php else: ?>
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <?php
                                        $statusClass = 'status-pending';
                                        switch (strtolower($order['status'] ?? '')) {
                                            case 'processing': $statusClass = 'status-processing'; break;
                                            case 'shipped': $statusClass = 'status-shipped'; break;
                                            case 'delivered': $statusClass = 'status-delivered'; break;
                                            case 'cancelled': $statusClass = 'status-cancelled'; break;
                                            default: $statusClass = 'status-pending';
                                        }
                                    ?>
                                    <tr>
                                        <td>#<?php echo htmlspecialchars($order['order_id']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                        <td><span class="order-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars(ucfirst($order['status'] ?? 'Pending')); ?></span></td>
                                        <td><a href="view_order.php?id=<?php echo $order['order_id']; ?>" class="btn" style="background: var(--primary); padding: 8px 12px; border-radius: 6px; color: white; text-decoration: none;">View</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </section>

        </div>

        <footer class="user-footer">
            &copy; <?php echo date('Y'); ?> Elegance Luxe. All rights reserved.
        </footer>
    </main>

    <script>
        // User menu toggle
        document.getElementById('userAvatar').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('userMenu').classList.toggle('active');
        });

        // Close menu on outside click
        document.addEventListener('click', function() {
            document.getElementById('userMenu').classList.remove('active');
        });

        // Prevent clicks inside menu from closing it
        document.getElementById('userMenu').addEventListener('click', function(e) {
            e.stopPropagation();
        });
    </script>
</body>
</html>
