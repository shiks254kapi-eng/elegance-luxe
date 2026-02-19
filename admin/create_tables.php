<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$host = 'localhost';
$dbname = 'elegance_luxe';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create products table
    $sql = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        category VARCHAR(100),
        stock INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Products table created<br>";
    
    // Add sample products
    $sampleProducts = [
        ['Lilac Stiletto Heels', 'Elegant lilac heels with crystal details', 129.99, 'Heels', 15],
        ['Designer Handbag', 'Luxury leather handbag', 299.99, 'Bags', 8],
        ['Diamond Necklace', '18K gold necklace', 599.99, 'Jewelry', 5],
        ['Silk Scarf', 'Handmade silk scarf', 89.99, 'Accessories', 20]
    ];
    
    $stmt = $conn->prepare("INSERT IGNORE INTO products (name, description, price, category, stock) VALUES (?, ?, ?, ?, ?)");
    foreach ($sampleProducts as $product) {
        $stmt->execute($product);
    }
    echo "✅ Sample products added<br>";
    
    // Create orders table
    $sql = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_name VARCHAR(255),
        total_amount DECIMAL(10,2) NOT NULL,
        status VARCHAR(50) DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);
    echo "✅ Orders table created<br>";
    
    // Add sample orders
    $sampleOrders = [
        ['John Doe', 429.98, 'completed'],
        ['Jane Smith', 299.99, 'processing'],
        ['Mike Johnson', 89.99, 'pending']
    ];
    
    $stmt = $conn->prepare("INSERT IGNORE INTO orders (customer_name, total_amount, status) VALUES (?, ?, ?)");
    foreach ($sampleOrders as $order) {
        $stmt->execute($order);
    }
    echo "✅ Sample orders added<br>";
    
    echo "<br><h3>✅ All tables created successfully!</h3>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>