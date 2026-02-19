<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

echo "<h2>Fixing Database Structure...</h2>";
echo "<div style='padding: 20px; background: #f5f0ff; border-radius: 10px;'>";

try {
    // 1. Check and fix admins table
    $sql = "SHOW COLUMNS FROM admins LIKE 'fullname'";
    $stmt = $conn->query($sql);
    if ($stmt->rowCount() == 0) {
        // Add fullname column
        $sql = "ALTER TABLE admins ADD COLUMN fullname VARCHAR(100) DEFAULT 'Administrator' AFTER id";
        $conn->exec($sql);
        echo "✅ Added 'fullname' column to admins table<br>";
        
        // Update existing admin
        $updateSql = "UPDATE admins SET fullname = 'Admin User' WHERE email = 'admin@eleganceluxe.com'";
        $conn->exec($updateSql);
        echo "✅ Updated admin name<br>";
    }
    
    // 2. Create products table (if not exists)
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(100),
        stock INT DEFAULT 0,
        image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Products table created/checked<br>";
    
    // Add sample products if empty
    $check = $conn->query("SELECT COUNT(*) as count FROM products");
    $count = $check->fetch()['count'];
    
    if ($count == 0) {
        $sampleProducts = [
            ['Lilac Evening Gown', 'Elegant lilac evening dress with crystal embroidery', 299.99, 'Dresses', 10],
            ['Designer Handbag', 'Luxury leather handbag with gold hardware', 499.99, 'Bags', 5],
            ['Diamond Necklace', '18K white gold necklace with diamonds', 1299.99, 'Jewelry', 3],
            ['Silk Scarf', 'Handmade silk scarf with floral pattern', 89.99, 'Accessories', 25],
            ['Leather Boots', 'High-quality leather ankle boots', 199.99, 'Shoes', 15],
            ['Perfume Set', 'Premium fragrance collection', 149.99, 'Fragrances', 20],
            ['Evening Clutch', 'Sparkling evening clutch bag', 79.99, 'Bags', 12],
            ['Pearl Earrings', 'Freshwater pearl earrings', 159.99, 'Jewelry', 8]
        ];
        
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, category, stock) VALUES (?, ?, ?, ?, ?)");
        foreach ($sampleProducts as $product) {
            $stmt->execute($product);
        }
        echo "✅ Added " . count($sampleProducts) . " sample products<br>";
    }
    
    // 3. Create orders table (if not exists)
    $sql = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(50) UNIQUE,
        customer_name VARCHAR(255),
        customer_email VARCHAR(255),
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
        shipping_address TEXT,
        payment_method VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Orders table created/checked<br>";
    
    // Add sample orders if empty
    $check = $conn->query("SELECT COUNT(*) as count FROM orders");
    $count = $check->fetch()['count'];
    
    if ($count == 0) {
        $sampleOrders = [
            ['ORD-2024-001', 'Emily Johnson', 'emily@email.com', 799.97, 'delivered'],
            ['ORD-2024-002', 'Michael Brown', 'michael@email.com', 499.99, 'processing'],
            ['ORD-2024-003', 'Sarah Williams', 'sarah@email.com', 1299.99, 'shipped'],
            ['ORD-2024-004', 'David Miller', 'david@email.com', 249.98, 'pending'],
            ['ORD-2024-005', 'Jessica Davis', 'jessica@email.com', 89.99, 'cancelled']
        ];
        
        $stmt = $conn->prepare("INSERT INTO orders (order_number, customer_name, customer_email, total_amount, status) VALUES (?, ?, ?, ?, ?)");
        foreach ($sampleOrders as $order) {
            $stmt->execute($order);
        }
        echo "✅ Added " . count($sampleOrders) . " sample orders<br>";
    }
    
    // 4. Create customers table (if not exists)
    $sql = "CREATE TABLE IF NOT EXISTS customers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone VARCHAR(20),
        address TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Customers table created/checked<br>";
    
    // Add sample customers if empty
    $check = $conn->query("SELECT COUNT(*) as count FROM customers");
    $count = $check->fetch()['count'];
    
    if ($count == 0) {
        $sampleCustomers = [
            ['Emily Johnson', 'emily@email.com', '+1 234-567-8901', '123 Main St, New York'],
            ['Michael Brown', 'michael@email.com', '+1 234-567-8902', '456 Park Ave, London'],
            ['Sarah Williams', 'sarah@email.com', '+1 234-567-8903', '789 Oak St, Paris'],
            ['David Miller', 'david@email.com', '+1 234-567-8904', '321 Pine Rd, Tokyo']
        ];
        
        $stmt = $conn->prepare("INSERT IGNORE INTO customers (full_name, email, phone, address) VALUES (?, ?, ?, ?)");
        foreach ($sampleCustomers as $customer) {
            $stmt->execute($customer);
        }
        echo "✅ Added " . count($sampleCustomers) . " sample customers<br>";
    }
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Database structure fixed successfully!</h3>";
    echo "<p><a href='dashboard.php' style='display: inline-block; padding: 10px 20px; background: #9d7bd8; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px;'>Go to Dashboard</a></p>";
    
} catch(PDOException $e) {
    echo "<div style='color: red; padding: 15px; background: #ffe6e6; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}

echo "</div>";
?>