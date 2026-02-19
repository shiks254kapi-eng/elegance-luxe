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
$valid_token = false;
$email = '';

// Check if token is valid
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    try {
        // Check if token exists and is not expired
        $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        $reset_request = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($reset_request) {
            $valid_token = true;
            $email = $reset_request['email'];
        } else {
            $error = "Invalid or expired reset token. Please request a new password reset.";
        }
    } catch(PDOException $e) {
        $error = "Database error occurred";
    }
} else {
    $error = "No reset token provided";
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $token = $_POST['token'];
    
    if (empty($new_password) || empty($confirm_password)) {
        $error = "Please fill in all fields";
    } elseif (strlen($new_password) < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        try {
            // Verify token again
            $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND expires_at > NOW()");
            $stmt->execute([$token]);
            $reset_request = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($reset_request) {
                $email = $reset_request['email'];
                
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update admin password
                $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE email = ?");
                $stmt->execute([$hashed_password, $email]);
                
                // Delete used token
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
                $stmt->execute([$token]);
                
                // Redirect to success page
                $_SESSION['reset_success'] = true;
                header("Location: password_reset_success.php");
                exit();
            } else {
                $error = "Invalid or expired reset token";
            }
        } catch(PDOException $e) {
            $error = "Database error occurred";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegance Luxe | Reset Password</title>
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
            top: 15%;
            left: 10%;
            width: 100px;
            height: 100px;
            background: url('https://cdn-icons-png.flaticon.com/512/2589/2589909.png') no-repeat center;
            background-size: contain;
            animation: floatUp 25s infinite linear;
        }

        .shoe-pattern:nth-child(2) {
            bottom: 15%;
            right: 10%;
            width: 80px;
            height: 80px;
            background: url('https://cdn-icons-png.flaticon.com/512/2589/2589909.png') no-repeat center;
            background-size: contain;
            animation: floatDown 30s infinite linear;
        }

        @keyframes floatUp {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-60px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        @keyframes floatDown {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(60px) rotate(180deg); }
            100% { transform: translateY(0) rotate(360deg); }
        }

        /* Main container */
        .container {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(157, 123, 216, 0.15);
            padding: 50px 40px;
            position: relative;
            z-index: 1;
            margin: 20px;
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

        /* Form styling */
        .form-group {
            margin-bottom: 20px;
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

        /* Password strength indicator */
        .password-strength {
            margin-top: 8px;
            display: flex;
            gap: 5px;
        }

        .strength-bar {
            flex: 1;
            height: 4px;
            border-radius: 2px;
            background: #e0e0e0;
            transition: background 0.3s ease;
        }

        .strength-bar.active {
            background: #9d7bd8;
        }

        .strength-text {
            font-size: 12px;
            color: #888;
            margin-top: 5px;
            text-align: right;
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

        .btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Password toggle */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #9d7bd8;
            cursor: pointer;
            font-size: 18px;
            padding: 5px;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .password-toggle:hover {
            background: rgba(157, 123, 216, 0.1);
        }

        /* Password match indicator */
        .password-match {
            font-size: 14px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
            display: none;
        }

        .match-valid {
            color: #27ae60;
        }

        .match-invalid {
            color: #d32f2f;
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

        @media (max-width: 576px) {
            .container {
                padding: 30px 25px;
                margin: 15px;
            }
            
            .brand-logo {
                font-size: 32px;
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
        <div class="brand-header">
            <h1 class="brand-logo">ELEGANCE LUXE</h1>
            <div class="brand-subtitle">RESET PASSWORD</div>
        </div>

        <?php if ($error && !$valid_token): ?>
            <div class="message error-message">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            
            <div class="login-link">
                <a href="forgot_password.php" class="btn-secondary">
                    <i class="fas fa-key"></i>
                    <span>Request New Reset Link</span>
                </a>
            </div>
            
        <?php else: ?>
            
            <?php if ($error): ?>
                <div class="message error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <div class="message" style="background: #f0f5ff; color: #9d7bd8; border-left: 4px solid #9d7bd8;">
                <i class="fas fa-user-shield"></i>
                <span>Reset password for: <strong><?php echo htmlspecialchars($email); ?></strong></span>
            </div>

            <form method="POST" action="" id="resetForm">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($_GET['token']); ?>">
                
                <div class="form-group">
                    <label class="input-label">New Password</label>
                    <div class="input-container">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="new_password" id="newPassword" class="form-input" placeholder="Enter new password" required>
                        <button type="button" class="password-toggle" id="toggleNewPassword" aria-label="Show password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="strengthBars">
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                        <div class="strength-bar"></div>
                    </div>
                    <div class="strength-text" id="strengthText">Password strength: Weak</div>
                </div>

                <div class="form-group">
                    <label class="input-label">Confirm New Password</label>
                    <div class="input-container">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="confirm_password" id="confirmPassword" class="form-input" placeholder="Confirm new password" required>
                        <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Show password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-match match-valid" id="passwordMatch">
                        <i class="fas fa-check-circle"></i>
                        <span>Passwords match</span>
                    </div>
                    <div class="password-match match-invalid" id="passwordMismatch">
                        <i class="fas fa-times-circle"></i>
                        <span>Passwords don't match</span>
                    </div>
                </div>

                <button type="submit" name="reset_password" class="btn-primary" <?php echo !$valid_token ? 'disabled' : ''; ?>>
                    <i class="fas fa-save"></i>
                    <span>Reset Password</span>
                </button>
            </form>

            <div class="login-link">
                <p>Remember your password?</p>
                <a href="login.php" class="btn-secondary">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Back to Login</span>
                </a>
            </div>
            
        <?php endif; ?>
    </div>

    <script>
        <?php if ($valid_token): ?>
        // Toggle password visibility
        document.getElementById('toggleNewPassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('newPassword');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.setAttribute('aria-label', 'Hide password');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.setAttribute('aria-label', 'Show password');
            }
        });

        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmInput = document.getElementById('confirmPassword');
            const icon = this.querySelector('i');
            
            if (confirmInput.type === 'password') {
                confirmInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                this.setAttribute('aria-label', 'Hide password');
            } else {
                confirmInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                this.setAttribute('aria-label', 'Show password');
            }
        });

        // Password strength checker
        const passwordInput = document.getElementById('newPassword');
        const strengthBars = document.getElementById('strengthBars').querySelectorAll('.strength-bar');
        const strengthText = document.getElementById('strengthText');
        const passwordMatch = document.getElementById('passwordMatch');
        const passwordMismatch = document.getElementById('passwordMismatch');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Reset bars
            strengthBars.forEach(bar => bar.classList.remove('active'));
            
            // Length check
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;
            
            // Character type checks
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Update bars and text
            for (let i = 0; i < strength; i++) {
                if (i < strengthBars.length) {
                    strengthBars[i].classList.add('active');
                }
            }
            
            let text = '';
            if (strength <= 2) {
                text = 'Weak';
                strengthText.style.color = '#d32f2f';
            } else if (strength <= 4) {
                text = 'Good';
                strengthText.style.color = '#f39c12';
            } else {
                text = 'Strong';
                strengthText.style.color = '#27ae60';
            }
            
            strengthText.textContent = `Password strength: ${text}`;
            
            // Check password match
            checkPasswordMatch();
        });

        // Password confirmation check
        const confirmPasswordInput = document.getElementById('confirmPassword');
        
        function checkPasswordMatch() {
            if (passwordInput.value === '' && confirmPasswordInput.value === '') {
                passwordMatch.style.display = 'none';
                passwordMismatch.style.display = 'none';
                return;
            }
            
            if (passwordInput.value === confirmPasswordInput.value && passwordInput.value.length >= 8) {
                passwordMatch.style.display = 'flex';
                passwordMismatch.style.display = 'none';
            } else {
                passwordMatch.style.display = 'none';
                passwordMismatch.style.display = 'flex';
            }
        }
        
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);

        // Form submission
        const resetForm = document.getElementById('resetForm');
        resetForm.addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            // Basic validation
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long');
                passwordInput.focus();
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                confirmPasswordInput.focus();
                return;
            }
            
            // Show loading animation
            const submitBtn = this.querySelector('.btn-primary');
            const originalHTML = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Resetting Password...</span>';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds if something goes wrong
            setTimeout(() => {
                submitBtn.innerHTML = originalHTML;
                submitBtn.disabled = false;
            }, 5000);
        });

        // Initialize visibility
        passwordMatch.style.display = 'none';
        passwordMismatch.style.display = 'none';
        <?php endif; ?>
    </script>
</body>
</html>