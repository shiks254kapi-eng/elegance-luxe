<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle order status update
if (isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->execute([$status, $order_id]);
    
    header("Location: orders.php?success=Order updated successfully");
    exit();
}

// Get all orders with user info
$orders = $conn->query("
    SELECT o.*, u.full_name, u.email 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.user_id 
    ORDER BY o.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Orders | Elegance Luxe Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        :root {
            --primary: #9d7bd8;
            --primary-dark: #7a5bd6;
            --primary-light: #f5f0ff;
        }
        body { background: var(--primary-light); display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: linear-gradient(180deg, var(--primary) 0%, var(--primary-dark) 100%); color: white; padding: 20px 0; position: fixed; height: 100vh; }
        .main-content { flex: 1; margin-left: 250px; padding: 20px; }
        .card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: var(--primary-light); color: var(--primary-dark); font-weight: 500; }
        .status { padding: 5px 10px; border-radius: 15px; font-size: 12px; font-weight: 500; }
        .pending { background: #fff3cd; color: #856404; }
        .processing { background: #cce5ff; color: #004085; }
        .completed { background: #d4edda; color: #155724; }
        .cancelled { background: #f8d7da; color: #721c24; }
        select { padding: 5px; border-radius: 5px; border: 1px solid #ddd; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div style="padding: 20px; text-align: center;">
            <div style="font-size: 36px; margin-bottom: 10px; background: linear-gradient(135deg, #fff, #f0e6ff); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">EL</div>
            <div>Elegance Luxe</div>
        </div>
        <nav style="padding: 20px;">
            <a href="dashboard.php" style="display: block; padding: 10px; color: white; text-decoration: none; margin-bottom: 10px;">
                <i class="fas fa-home"></i> Dashboard
            </a>
            <a href="products.php" style="display: block; padding: 10px; color: white; text-decoration: none; margin-bottom: 10px;">
                <i class="fas fa-box"></i> Products
            </a>
            <a href="orders.php" style="display: block; padding: 10px; color: white; text-decoration: none; margin-bottom: 10px; background: rgba(255,255,255,0.1); border-radius: 5px;">
                <i class="fas fa-shopping-cart"></i> Orders
            </a>
            <a href="logout.php" style="display: block; padding: 10px; color: white; text-decoration: none; margin-top: 30px;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <h1 style="color: var(--primary-dark); margin-bottom: 30px;">Orders Management</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <?php echo htmlspecialchars($_GET['success']); ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>#<?php echo $order['order_id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($order['full_name'] ?: 'Guest'); ?><br>
                            <small><?php echo htmlspecialchars($order['email'] ?: ''); ?></small>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                        <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td>
                            <span class="status <?php echo $order['status']; ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $order['status'] == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>