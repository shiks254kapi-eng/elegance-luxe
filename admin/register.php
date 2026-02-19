<?php
session_start();
require_once __DIR__ . '/../config/db.php';

// Check if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';
$isLogin = true;

if (isset($_GET['mode'])) {
    $isLogin = ($_GET['mode'] === 'login');
}

// Handle Login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_email'] = $admin['email'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password";
        $isLogin = true;
    }
}

// Handle Registration
if (isset($_POST['register'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required";
        $isLogin = false;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address";
        $isLogin = false;
    } elseif ($password !== $confirm_password) {
        $error = "Passwords don't match";
        $isLogin = false;
    } elseif (strlen($password) < 8) {
        $error = "Password must be 8+ characters";
        $isLogin = false;
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $error = "Password must contain uppercase, number, and special character";
        $isLogin = false;
    } else {
        $check = $conn->prepare("SELECT admin_id FROM admins WHERE email = ?");
        $check->execute([$email]);
        
        if ($check->rowCount() > 0) {
            $error = "Email already registered";
            $isLogin = false;
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO admins (email, password) VALUES (?, ?)");
            
            if ($stmt->execute([$email, $hashedPassword])) {
                $success = "Registration successful! Please login.";
                $isLogin = true;
            } else {
                $error = "Registration failed";
                $isLogin = false;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Login | Elegance Luxe</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body {
            background: linear-gradient(135deg, #bc70efff 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            padding: 0;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            color: white;
        }
        
        .sidebar-logo {
            font-size: 36px;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #fff, #f0e6ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 300;
            letter-spacing: 2px;
            text-align: center;
        }
        
        .sidebar h2 {
            font-size: 22px;
            font-weight: 300;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .sidebar-features {
            margin-top: 40px;
            flex-grow: 1;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            padding: 15px;
            margin-bottom: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            transition: 0.3s;
        }
        
        .feature-item:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }
        
        .feature-icon {
            font-size: 20px;
            margin-right: 15px;
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .feature-text h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .feature-text p {
            font-size: 12px;
            opacity: 0.8;
        }
        
        .sidebar-footer {
            font-size: 12px;
            text-align: center;
            opacity: 0.7;
            margin-top: 30px;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .auth-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }
        
        .auth-header {
            background: linear-gradient(135deg, #9d7bd8 0%, #8a6bd6 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }
        
        .auth-tabs {
            display: flex;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 5px;
            margin-top: 20px;
        }
        
        .tab {
            flex: 1;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            border-radius: 8px;
            font-weight: 500;
            transition: 0.3s;
            color: rgba(255,255,255,0.9);
        }
        
        .tab.active {
            background: white;
            color: #9d7bd8;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .auth-form {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #6b5b95;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input {
            width: 100%;
            padding: 14px 45px 14px 14px;
            border: 2px solid #e9e1ff;
            border-radius: 10px;
            font-size: 16px;
            transition: 0.3s;
            background: #fcfaff;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #9d7bd8;
            box-shadow: 0 0 0 3px rgba(157,123,216,0.1);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 42px;
            cursor: pointer;
            color: #9d7bd8;
            font-size: 18px;
            user-select: none;
        }
        
        /* Password strength - ONLY for registration */
        .password-strength {
            margin-top: 10px;
            height: 6px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
            display: none;
        }
        
        .strength-meter {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .strength-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
            text-align: right;
        }
        
        .strength-requirements {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
            padding-left: 15px;
        }
        
        .strength-requirements li {
            margin-bottom: 5px;
            list-style-type: none;
            position: relative;
            padding-left: 20px;
        }
        
        .strength-requirements li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #ccc;
        }
        
        .strength-requirements li.valid:before {
            color: #4caf50;
        }
        
        .message {
            padding: 12px;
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
        
        .auth-button {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #9d7bd8 0%, #8a6bd6 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        
        .auth-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(157,123,216,0.3);
        }
        
        .switch-mode {
            text-align: center;
            margin-top: 20px;
            color: #6b5b95;
            font-size: 14px;
        }
        
        .switch-mode a {
            color: #9d7bd8;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-footer {
            text-align: center;
            padding: 20px;
            color: #9d7bd8;
            font-size: 13px;
            border-top: 1px solid #f0ebff;
        }
        
        .form-view {
            display: none;
        }
        
        .form-view.active {
            display: block;
        }
        
        @media (max-width: 1024px) {
            body {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 20px;
                border-right: none;
                border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            }
            
            .feature-item {
                display: inline-block;
                width: calc(33.333% - 10px);
                margin: 5px;
                vertical-align: top;
            }
        }
        
        @media (max-width: 768px) {
            .feature-item {
                width: calc(50% - 10px);
            }
        }
        
        @media (max-width: 480px) {
            .feature-item {
                width: 100%;
            }
            
            .auth-form {
                padding: 20px;
            }
            
            .auth-header {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-logo">EL</div>
        <h2>Elegance Luxe</h2>
        <p>Administration Portal</p>
        
        <div class="sidebar-features">
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="feature-text">
                    <h4>Secure Access</h4>
                    <p>Encrypted authentication</p>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="feature-text">
                    <h4>Dashboard Analytics</h4>
                    <p>Real-time insights</p>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-users-cog"></i>
                </div>
                <div class="feature-text">
                    <h4>Admin Management</h4>
                    <p>Role-based control</p>
                </div>
            </div>
            
            <div class="feature-item">
                <div class="feature-icon">
                    <i class="fas fa-database"></i>
                </div>
                <div class="feature-text">
                    <h4>Data Management</h4>
                    <p>Full CRUD operations</p>
                </div>
            </div>
        </div>
        
        <div class="sidebar-footer">
            <p><i class="fas fa-lock"></i> Secure Connection</p>
            <p>Version 2.1.4</p>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="auth-container">
            <div class="auth-header">
                <h1><?php echo $isLogin ? 'Welcome Back' : 'Create Account'; ?></h1>
                <p><?php echo $isLogin ? 'Sign in to your admin account' : 'Register new admin account'; ?></p>
                
                <div class="auth-tabs">
                    <div class="tab <?php echo $isLogin ? 'active' : ''; ?>" onclick="window.location='?mode=login'">Login</div>
                    <div class="tab <?php echo !$isLogin ? 'active' : ''; ?>" onclick="window.location='?mode=register'">Register</div>
                </div>
            </div>
            
            <div class="auth-form">
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Login Form -->
                <div id="login-form" class="form-view <?php echo $isLogin ? 'active' : ''; ?>">
                    <form method="POST">
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="admin@eleganceluxe.com" 
                                   value="<?php echo isset($_POST['email']) && $isLogin ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" id="login-password" required placeholder="Enter password">
                            <span class="password-toggle" onclick="togglePassword('login-password', this)">
                                <i class="fas fa-eye-slash"></i>
                            </span>
                        </div>
                        <button type="submit" name="login" class="auth-button">
                            <i class="fas fa-sign-in-alt"></i> Sign In
                        </button>
                    </form>
                    <div class="switch-mode">
                        Don't have an account? <a href="?mode=register">Register here</a>
                    </div>
                </div>
                
                <!-- Register Form -->
                <div id="register-form" class="form-view <?php echo !$isLogin ? 'active' : ''; ?>">
                    <form method="POST" id="registerForm">
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required placeholder="admin@eleganceluxe.com"
                                   value="<?php echo isset($_POST['email']) && !$isLogin ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" id="register-password" required 
                                   placeholder="Minimum 8 characters" onkeyup="checkPasswordStrength(this.value)">
                            <span class="password-toggle" onclick="togglePassword('register-password', this)">
                                <i class="fas fa-eye-slash"></i>
                            </span>
                            <!-- Password strength indicators - ONLY SHOW ON REGISTRATION -->
                            <div class="password-strength" id="password-strength">
                                <div class="strength-meter" id="strength-meter"></div>
                            </div>
                            <div class="strength-text" id="strength-text">Password strength: None</div>
                            <ul class="strength-requirements" id="strength-requirements">
                                <li id="req-length">At least 8 characters</li>
                                <li id="req-uppercase">Contains uppercase letter</li>
                                <li id="req-number">Contains number</li>
                                <li id="req-special">Contains special character</li>
                            </ul>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm-password" required 
                                   placeholder="Re-enter password" onkeyup="checkPasswordMatch()">
                            <span class="password-toggle" onclick="togglePassword('confirm-password', this)">
                                <i class="fas fa-eye-slash"></i>
                            </span>
                            <div class="strength-text" id="match-text"></div>
                        </div>
                        <button type="submit" name="register" class="auth-button" id="register-button">
                            <i class="fas fa-user-plus"></i> Create Account
                        </button>
                    </form>
                    <div class="switch-mode">
                        Already have an account? <a href="?mode=login">Login here</a>
                    </div>
                </div>
            </div>
            
            <div class="auth-footer">
                <i class="fas fa-clock"></i> Last login: --:--:-- | 
                <i class="fas fa-server"></i> Server: Online
            </div>
        </div>
    </div>
    
    <script>
        
        function toggleForm() {
            document.querySelectorAll('.form-view').forEach(form => {
                form.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            if (window.location.search.includes('register')) {
                document.getElementById('register-form').classList.add('active');
                document.querySelectorAll('.tab')[1].classList.add('active');
                // Reset password strength when switching to register
                resetPasswordStrength();
            } else {
                document.getElementById('login-form').classList.add('active');
                document.querySelectorAll('.tab')[0].classList.add('active');
                // Clear password strength indicators when switching to login
                clearPasswordStrength();
            }
        }
        
        function togglePassword(inputId, toggleElement) {
            const input = document.getElementById(inputId);
            const icon = toggleElement.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            }
        }
        
        function checkPasswordStrength(password) {
            // Only run if we're on the registration form
            if (!document.getElementById('register-form').classList.contains('active')) {
                return;
            }
            
            const strengthBar = document.getElementById('strength-meter');
            const strengthText = document.getElementById('strength-text');
            const strengthContainer = document.getElementById('password-strength');
            const registerButton = document.getElementById('register-button');
            
            // Reset requirements
            document.querySelectorAll('.strength-requirements li').forEach(li => {
                li.classList.remove('valid');
            });
            
            if (password.length === 0) {
                strengthContainer.style.display = 'none';
                strengthText.textContent = 'Password strength: None';
                registerButton.disabled = false;
                registerButton.style.opacity = '1';
                return;
            }
            
            strengthContainer.style.display = 'block';
            
            let strength = 0;
            let color = '#d46a6a';
            let text = 'Very Weak';
            
            // Check length
            if (password.length >= 8) {
                strength += 25;
                document.getElementById('req-length').classList.add('valid');
            }
            
            // Check uppercase
            if (/[A-Z]/.test(password)) {
                strength += 25;
                document.getElementById('req-uppercase').classList.add('valid');
            }
            
            // Check numbers
            if (/[0-9]/.test(password)) {
                strength += 25;
                document.getElementById('req-number').classList.add('valid');
            }
            
            // Check special characters
            if (/[^A-Za-z0-9]/.test(password)) {
                strength += 25;
                document.getElementById('req-special').classList.add('valid');
            }
            
            // Set strength level
            if (strength <= 25) {
                color = '#d46a6a';
                text = 'Very Weak';
            } else if (strength <= 50) {
                color = '#ff9800';
                text = 'Weak';
            } else if (strength <= 75) {
                color = '#ffc107';
                text = 'Good';
            } else {
                color = '#4caf50';
                text = 'Strong';
            }
            
            // Update UI
            strengthBar.style.width = strength + '%';
            strengthBar.style.backgroundColor = color;
            strengthText.textContent = 'Password strength: ' + text;
            strengthText.style.color = color;
            
            // Enable/disable register button based on minimum strength
            registerButton.disabled = strength < 75;
            if (strength < 75) {
                registerButton.style.opacity = '0.6';
                registerButton.title = 'Password must be at least "Good" strength';
            } else {
                registerButton.style.opacity = '1';
                registerButton.title = '';
            }
        }
        
        function checkPasswordMatch() {
            // Only run if we're on the registration form
            if (!document.getElementById('register-form').classList.contains('active')) {
                return;
            }
            
            const password = document.getElementById('register-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            const matchText = document.getElementById('match-text');
            const registerButton = document.getElementById('register-button');
            
            if (confirmPassword.length === 0) {
                matchText.textContent = '';
                matchText.style.color = '';
                return;
            }
            
            if (password === confirmPassword) {
                matchText.textContent = '✓ Passwords match';
                matchText.style.color = '#4caf50';
                // Re-enable button if it was disabled by mismatch
                if (registerButton.disabled && password.length >= 8) {
                    registerButton.disabled = false;
                    registerButton.style.opacity = '1';
                }
            } else {
                matchText.textContent = '✗ Passwords do not match';
                matchText.style.color = '#d46a6a';
                registerButton.disabled = true;
                registerButton.style.opacity = '0.6';
                registerButton.title = 'Passwords do not match';
            }
        }
        
        function resetPasswordStrength() {
            const strengthContainer = document.getElementById('password-strength');
            const strengthBar = document.getElementById('strength-meter');
            const strengthText = document.getElementById('strength-text');
            const matchText = document.getElementById('match-text');
            const registerButton = document.getElementById('register-button');
            
            if (strengthContainer) {
                strengthContainer.style.display = 'none';
                strengthBar.style.width = '0%';
                strengthText.textContent = 'Password strength: None';
                strengthText.style.color = '#666';
                matchText.textContent = '';
                
                document.querySelectorAll('.strength-requirements li').forEach(li => {
                    li.classList.remove('valid');
                });
                
                registerButton.disabled = false;
                registerButton.style.opacity = '1';
                registerButton.title = '';
            }
        }
        
        function clearPasswordStrength() {
            // Hide password strength indicators when on login page
            const strengthContainer = document.getElementById('password-strength');
            const strengthText = document.getElementById('strength-text');
            const matchText = document.getElementById('match-text');
            
            if (strengthContainer) {
                strengthContainer.style.display = 'none';
            }
            if (strengthText) {
                strengthText.style.display = 'none';
            }
            if (matchText) {
                matchText.style.display = 'none';
            }
            
            // Hide requirements list on login
            const requirements = document.getElementById('strength-requirements');
            if (requirements) {
                requirements.style.display = 'none';
            }
        }
        
        // Initialize
        toggleForm();
        
        // Add event listener to form to prevent submission if password is weak
        document.getElementById('registerForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('register-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters long');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match');
                return;
            }
            
            // Check strength requirements
            const hasUpperCase = /[A-Z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[^A-Za-z0-9]/.test(password);
            
            if (!hasUpperCase || !hasNumber || !hasSpecial) {
                e.preventDefault();
                alert('Password must contain at least one uppercase letter, one number, and one special character');
                return;
            }
        });
        
        // Auto-switch to login if registration successful
        <?php if ($success): ?>
            setTimeout(() => {
                window.location.href = '?mode=login';
            }, 2000);
        <?php endif; ?>
        
        // Hide password strength indicators on page load if we're on login
        <?php if ($isLogin): ?>
        document.addEventListener('DOMContentLoaded', function() {
            clearPasswordStrength();
        });
        // Add this at the end of your JavaScript
document.getElementById('register-password')?.addEventListener('input', function(e) {
    console.log('Password input:', e.target.value);
    console.log('Button disabled:', document.getElementById('register-button').disabled);
});

// Force enable button on page load
window.addEventListener('load', function() {
    const registerButton = document.getElementById('register-button');
    if (registerButton) {
        registerButton.disabled = false;
        registerButton.style.opacity = '1';
        registerButton.style.cursor = 'pointer';
    }
});
        <?php endif; ?>
    </script>
</body>
</html>