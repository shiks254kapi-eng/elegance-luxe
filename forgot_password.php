<?php
session_start();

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

$error = '';
$success = '';

// Handle password reset request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        try {
            // Check if email exists
            $stmt = $conn->prepare("SELECT id, email FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin) {
                // Generate reset token
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store token in database
                $stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$email, $token, $expires]);
                
                // In a real application, you would send an email here
                // For demo purposes, we'll show a link
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                $success = "Password reset link has been generated. <br><br>";
                $success .= "For demo purposes, your reset link is:<br>";
                $success .= "<a href='$reset_link' style='color: #9d7bd8; word-break: break-all;'>$reset_link</a><br><br>";
                $success .= "In a real application, this link would be sent to your email.";
                
            } else {
                $error = "No account found with that email address";
            }
        } catch(PDOException $e) {
            $error = "Database error occurred";
        }
    } else {
        $error = "Please enter a valid email address";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegance Luxe | Forgot Password</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f0ff 0%, #e6d7ff 50%, #d8c6ff 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Subtle shoe patterns */
        .shoe-pattern {
            position: absolute;
            opacity: 0.03;
            z-index: 0;
            pointer-events: none;
        }

        .shoe-pattern:nth-child(1) {
            top: 10%;
            left: 5%;
            width: 120px;
            height: 120px;
            background: url('https://cdn-icons-png.flaticon.com/512/2589/2589909.png') no-repeat center;
            background-size: contain;
            animation: floatRight 25s infinite linear;
        }

        .shoe-pattern:nth-child(2) {
            bottom: 20%;
            right: 10%;
            width: 100px;
            height: 100px;
            background: url('https://cdn-icons-png.flaticon.com/512/2589/2589909.png') no-repeat center;
            background-size: contain;
            animation: floatLeft 30s infinite linear;
            transform: rotate(45deg);
        }

        @keyframes floatRight {
            0% { transform: translateX(0) rotate(0deg); }
            50% { transform: translateX(100px) rotate(180deg); }
            100% { transform: translateX(0) rotate(360deg); }
        }

        @keyframes floatLeft {
            0% { transform: translateX(0) rotate(45deg); }
            50% { transform: translateX(-100px) rotate(225deg); }
            100% { transform: translateX(0) rotate(405deg); }
        }

        /* Main container */
        .container {
            display: flex;
            width: 1000px;
            height: 600px;
            background: white;
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(157, 123, 216, 0.15);
            overflow: hidden;
            position: relative;
            z-index: 1;
        }

        /* Left side - Image */
        .image-side {
            flex: 1;
            background: linear-gradient(rgba(157, 123, 216, 0.1), rgba(157, 123, 216, 0.1)),
                        url('');
            background-size: cover;
            background-position: center;
            position: relative;
            overflow: hidden;
        }

        .image-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 40px;
            background: linear-gradient(transparent, rgba(157, 123, 216, 0.9));
            color: white;
        }

        .image-overlay h2 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .image-overlay p {
            font-size: 16px;
            opacity: 0.9;
        }

        /* Right side - Form */
        .form-side {
            flex: 1;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .brand-logo {
            font-size: 36px;
            font-weight: 700;
            color: #9d7bd8;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .brand-subtitle {
            color: #888;
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: 500;
        }

        /* Instructions */
        .instructions {
            background: #f8f5ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 4px solid #9d7bd8;
        }

        .instructions h3 {
            color: #9d7bd8;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .instructions p {
            color: #666;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Form styling */
        .form-group {
            margin-bottom: 25px;
        }

        .input-label {
            display: block;
            margin-bottom: 8px;
            color: #666;
            font-weight: 500;
            font-size: 14px;
        }

        .input-container {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9d7bd8;
            font-size: 18px;
        }

        .form-input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e6d7ff;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #faf8ff;
            color: #333;
        }

        .form-input::placeholder {
            color: #aaa;
        }

        .form-input:focus {
            border-color: #9d7bd8;
            box-shadow: 0 0 0 3px rgba(157, 123, 216, 0.1);
            outline: none;
            background: white;
        }

        /* Messages */
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
            animation: fadeIn 0.3s ease-in-out;
        }

        .success-message {
            background: #e8f7f0;
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }

        .error-message {
            background: #ffe6e6;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }

        /* Buttons */
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: #9d7bd8;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary:hover {
            background: #8a6bd6;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(157, 123, 216, 0.2);
        }

        .btn-primary:active {
            transform: translateY(0);
        }

        /* Back to login link */
        .login-link {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #eee;
        }

        .login-link p {
            color: #888;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .btn-secondary {
            display: inline-block;
            padding: 12px 30px;
            background: white;
            color: #9d7bd8;
            border: 2px solid #9d7bd8;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #9d7bd8;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(157, 123, 216, 0.2);
        }

        /* Responsive */
        @media (max-width: 1100px) {
            .container {
                width: 90%;
                height: auto;
                min-height: 600px;
            }
        }

        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                width: 95%;
            }
            
            .image-side {
                height: 200px;
            }
            
            .form-side {
                padding: 40px 30px;
            }
            
            .image-overlay {
                padding: 20px;
            }
            
            .image-overlay h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
    <!-- Subtle shoe patterns -->
    <div class="shoe-pattern"></div>
    <div class="shoe-pattern"></div>

    <!-- Main container -->
    <div class="container">
        <!-- Left side - Image -->
        <div class="image-side">
            <div class="image-overlay">
                <h2>Reset Your Password</h2>
                <p>Enter your email to receive password reset instructions</p>
            </div>
        </div>

        <!-- Right side - Form -->
        <div class="form-side">
            <div class="brand-header">
                <h1 class="brand-logo">ELEGANCE LUXE</h1>
                <div class="brand-subtitle">PASSWORD RECOVERY</div>
            </div>

            <div class="instructions">
                <h3><i class="fas fa-info-circle"></i> How it works:</h3>
                <p>Enter your email address below. We'll send you a link to reset your password. The link will expire in 1 hour for security.</p>
            </div>

            <?php if ($success): ?>
                <div class="message success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $success; ?></span>
                </div>
            <?php elseif ($error): ?>
                <div class="message error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="forgotForm">
                <div class="form-group">
                    <label class="input-label">Email Address</label>
                    <div class="input-container">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-input" placeholder="Enter your registered email" required autofocus>
                    </div>
                </div>

                <button type="submit" name="request_reset" class="btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Reset Link</span>
                </button>
            </form>

            <div class="login-link">
                <p>Remember your password?</p>
                <a href="login.php" class="btn-secondary">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Back to Login</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Form submission animation
        const forgotForm = document.getElementById('forgotForm');
        forgotForm.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('.btn-primary');
            const originalHTML = submitBtn.innerHTML;
            
            // Only add animation if form is valid
            if (this.checkValidity()) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sending...</span>';
                submitBtn.disabled = true;
                
                // Re-enable after 5 seconds if something goes wrong
                setTimeout(() => {
                    submitBtn.innerHTML = originalHTML;
                    submitBtn.disabled = false;
                }, 5000);
            }
        });
    </script>
</body>
</html>