<?php
session_start();

// Check if user came from reset password
if (!isset($_SESSION['reset_success'])) {
    header("Location: login.php");
    exit();
}

// Clear the session flag
unset($_SESSION['reset_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elegance Luxe | Password Reset Successful</title>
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
            top: 20%;
            left: 15%;
            width: 100px;
            height: 100px;
            background: url('https://cdn-icons-png.flaticon.com/512/2589/2589909.png') no-repeat center;
            background-size: contain;
            animation: floatRotate 20s infinite linear;
        }

        @keyframes floatRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Success container */
        .success-container {
            width: 100%;
            max-width: 500px;
            background: white;
            border-radius: 25px;
            box-shadow: 0 20px 40px rgba(157, 123, 216, 0.15);
            padding: 60px 40px;
            text-align: center;
            position: relative;
            z-index: 1;
            margin: 20px;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #9d7bd8, #8a6bd6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 48px;
            color: white;
            animation: bounce 1s ease infinite alternate;
        }

        @keyframes bounce {
            0% { transform: translateY(0); }
            100% { transform: translateY(-10px); }
        }

        .brand-logo {
            font-size: 36px;
            font-weight: 700;
            color: #9d7bd8;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }

        .success-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .success-message {
            color: #666;
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .success-details {
            background: #f8f5ff;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: left;
            border-left: 4px solid #9d7bd8;
        }

        .success-details h3 {
            color: #9d7bd8;
            margin-bottom: 10px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .success-details ul {
            list-style: none;
            padding-left: 0;
        }

        .success-details li {
            color: #666;
            margin-bottom: 8px;
            padding-left: 30px;
            position: relative;
        }

        .success-details li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #27ae60;
            font-weight: bold;
        }

        /* Buttons */
        .btn-primary {
            display: inline-block;
            padding: 16px 40px;
            background: #9d7bd8;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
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

        .button-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn-secondary {
            display: inline-block;
            padding: 16px 30px;
            background: white;
            color: #9d7bd8;
            border: 2px solid #9d7bd8;
            border-radius: 10px;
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
            .success-container {
                padding: 40px 25px;
                margin: 15px;
            }
            
            .brand-logo {
                font-size: 32px;
            }
            
            .success-title {
                font-size: 24px;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .btn-primary, .btn-secondary {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Subtle shoe pattern -->
    <div class="shoe-pattern"></div>

    <!-- Success container -->
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h1 class="brand-logo">ELEGANCE LUXE</h1>
        
        <h2 class="success-title">Password Reset Successful!</h2>
        
        <div class="success-message">
            Your password has been successfully reset. You can now log in with your new password.
        </div>
        
        <div class="success-details">
            <h3><i class="fas fa-shield-alt"></i> Security Information:</h3>
            <ul>
                <li>Your password has been updated securely</li>
                <li>The reset link has been deactivated</li>
                <li>You can now log in with your new credentials</li>
                <li>For security, we recommend using a unique password</li>
            </ul>
        </div>
        
        <div class="button-group">
            <a href="login.php" class="btn-primary">
                <i class="fas fa-sign-in-alt"></i>
                <span>Login to Your Account</span>
            </a>
            
            <a href="index.html" class="btn-secondary">
                <i class="fas fa-home"></i>
                <span>Back to Homepage</span>
            </a>
        </div>
    </div>

    <script>
        // Auto redirect after 10 seconds
        setTimeout(function() {
            window.location.href = 'login.php';
        }, 10000);
        
        // Show countdown
        let countdown = 10;
        const countdownElement = document.createElement('div');
        countdownElement.style.cssText = 'color: #888; font-size: 14px; margin-top: 20px;';
        countdownElement.innerHTML = `You will be redirected to login in <span id="countdown">${countdown}</span> seconds...`;
        document.querySelector('.button-group').after(countdownElement);
        
        const countdownDisplay = document.getElementById('countdown');
        const countdownInterval = setInterval(function() {
            countdown--;
            countdownDisplay.textContent = countdown;
            
            if (countdown <= 0) {
                clearInterval(countdownInterval);
            }
        }, 1000);
    </script>
</body>
</html>