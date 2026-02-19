<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

echo "<h2>Updating Users Database...</h2>";
echo "<div style='padding: 20px; background: #f5f0ff; border-radius: 10px;'>";

try {
    // Check if users table has proper columns
    $columns = $conn->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('username', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN username VARCHAR(50) UNIQUE AFTER email");
        echo "✅ Added username column<br>";
    }
    
    if (!in_array('phone', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email");
        echo "✅ Added phone column<br>";
    }
    
    if (!in_array('address', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN address TEXT AFTER phone");
        echo "✅ Added address column<br>";
    }
    
    if (!in_array('city', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN city VARCHAR(100) AFTER address");
        echo "✅ Added city column<br>";
    }
    
    if (!in_array('state', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN state VARCHAR(100) AFTER city");
        echo "✅ Added state column<br>";
    }
    
    if (!in_array('zip_code', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN zip_code VARCHAR(20) AFTER state");
        echo "✅ Added zip_code column<br>";
    }
    
    if (!in_array('country', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN country VARCHAR(100) DEFAULT 'USA' AFTER zip_code");
        echo "✅ Added country column<br>";
    }
    
    if (!in_array('profile_picture', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) AFTER country");
        echo "✅ Added profile_picture column<br>";
    }
    
    if (!in_array('status', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN status ENUM('active', 'inactive', 'suspended') DEFAULT 'active' AFTER profile_picture");
        echo "✅ Added status column<br>";
    }
    
    if (!in_array('email_verified', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN email_verified BOOLEAN DEFAULT FALSE AFTER status");
        echo "✅ Added email_verified column<br>";
    }
    
    if (!in_array('last_login', $columns)) {
        $conn->exec("ALTER TABLE users ADD COLUMN last_login TIMESTAMP NULL AFTER email_verified");
        echo "✅ Added last_login column<br>";
    }
    
    // Create user_wishlist table
    $sql = "CREATE TABLE IF NOT EXISTS user_wishlist (
        wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        UNIQUE KEY unique_wishlist (user_id, product_id)
    )";
    $conn->exec($sql);
    echo "✅ Created user_wishlist table<br>";
    
    // Create user_addresses table
    $sql = "CREATE TABLE IF NOT EXISTS user_addresses (
        address_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        address_type ENUM('billing', 'shipping') DEFAULT 'shipping',
        full_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        address_line1 VARCHAR(255) NOT NULL,
        address_line2 VARCHAR(255),
        city VARCHAR(100) NOT NULL,
        state VARCHAR(100) NOT NULL,
        zip_code VARCHAR(20) NOT NULL,
        country VARCHAR(100) DEFAULT 'USA',
        is_default BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $conn->exec($sql);
    echo "✅ Created user_addresses table<br>";
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✅ Users database updated successfully!</h3>";
    // link to the user login inside the admin/user folder
    echo "<p><a href='user/login.php' style='display: inline-block; padding: 10px 20px; background: #9d7bd8; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px;'>View User Login</a></p>";
    
} catch(PDOException $e) {
    echo "<div style='color: red; padding: 15px; background: #ffe6e6; border-radius: 5px; margin: 10px 0;'>";
    echo "❌ Error: " . $e->getMessage();
    echo "</div>";
}

echo "</div>";
?>