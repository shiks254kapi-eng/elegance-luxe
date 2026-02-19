<?php
require_once 'config/db.php';

echo "<h2>Setting up database...</h2>";

// Create admins table
$sql = "CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $conn->exec($sql);
    echo "✅ Admins table created<br>";
    
    // Add default admin
    $check = $conn->query("SELECT * FROM admins WHERE email = 'admin@eleganceluxe.com'");
    if ($check->rowCount() == 0) {
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO admins (email, password) VALUES (?, ?)");
        $stmt->execute(['admin@eleganceluxe.com', $hashedPassword]);
        echo "✅ Default admin created<br>";
        echo "Email: admin@eleganceluxe.com<br>";
        echo "Password: admin123<br>";
    } else {
        echo "ℹ️ Admin already exists<br>";
    }
    
    echo "<br><a href='login.php'>Go to Login</a>";
    
} catch(PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>