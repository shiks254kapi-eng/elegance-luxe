<?php
session_start();
require_once '../config.php';
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $agree_terms = isset($_POST['agree_terms']) ? 1 : 0;

    if(empty($username) || empty($password) || empty($confirm_password)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        if($stmt->fetch()) {
            $error = 'Username already taken.';
        } else {
            // Insert new admin
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (full_name, username, password, phone, email, agree_terms) VALUES (?, ?, ?, ?, ?, ?)");
            if($stmt->execute([$full_name, $username, $hashed_password, $phone, $email, $agree_terms])) {
                $success = 'Admin registered successfully. You can now <a href="login.php">login</a>.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
            //generate verification token
            $verication_token = bin2hex(random_bytes(32));
            
            //prepare the statement
            $stmt=$conn->prepare("INSERT INTO users (full_name, username, email, phone, hashed_password, verification_token, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            // Execute with the CORRECT order of parameters
            $stmt->execute([
                $full_name,
                $username,
                $email,
                $phone,
                $hashed_password,
                $verication_token

            ]);

            $user_id=$conn->lastInsertId();


            $success = 'Admin registered successfully. You can now <a href="login.php">login</a>.';
            
            
            //clear form
            $_POST = [];
            try
            {
                // Send verification email (example logic)
                $verification_link = "http://yourdomain.com/verify.php?token=$verication_token";
                $subject = "Verify Your Email";
                $message = "Please click the link below to verify your email:\n$verification_link";
                // In a real app, you would use mail() or a library like PHPMailer
                // mail($email, $subject, $message);
            } catch (Exception $e) {
                error_log("Failed to send verification email: " . $e->getMessage());
            }

        
        }
    }
        }
    

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Elegance Luxe</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        :root {
        --primary:#9d7bd8;
        --primary-light:#f5f0ff;
        --primary-dark:#7a5bd6;
        --secondary:#6b5b95;
        --sucess:#4caf50;
        --danger:#f44336;
        --warning:#ff9800;
        --white:#ffffff;
        --black:#000000;
        --gray:#808080;
        --light-gray:#f0f0f0;
        --dark-gray:#333333;
        --text:#333333;
        --background:#f9f9f9;
        --text-light:#666666;
        --text-dark:#111111;
        --border:#e0e0e0;
        --border-radius:8px;
        --transition:0.3s ease;
        }
        body{
          background:linear-gradient(135deg, var(--primary-light), var(--primary-dark));
            display:flex;
            justify-content:center;
            align-items:center;
            padding: 20px;
            min-height:100vh;
        
            
        }
        .register-container{
            background:var(--white);
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            width:100%;
            max-width:400px;
            overflow:hidden;
            position:relative

        }
        .decorative-circle{
            position:absolute;
            border-radius:50%;
            background:linear-gradient(135deg, var(--primary), var(--primary));
            opacity:0.1;
            z-index: 1;
        }
        .circle-1{
            width:300px;
            height:300px;
            top:-150px;
            right:-150px;
        }
        .circle-2{
            width:200px;
            height:200px;
            bottom:-100px;
            left:-100px;
        }
        .register-header{
            background:linear-gradient(135deg,var(--primary)0%, var(--primary-dark)100%);
            color:var(--white);
            padding: 40px;
            text-align:center;
            position:relative;
            z-index:2;
        
        }
.register-hearder::before{
    content:'';
    position:absolute;
    top:0;
    left:0;
    right:0;
    height:4px;
    background:linear-gradient(90deg, var(--primary), #b19cd9, var(--primary));
    
}
.brand-logo{
    font-size: 48px;
    margin-bottom:10px;
    background:linear-gradient(135deg,#ffffff, #f0e6ff)
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
    background-clip:text;
    font-weight:300;
    letter-spacing:3px;
}
.register-header h1{
    font-size: 28px;
font-weight:300;
margin-bottom:10px;
letter-spacing:1px;
}
.register-header p{
    opacity:0.9;
    font-size:14px;
    font-weight:300;
}
.form-group{
    margin-bottom:25px;
    position: relative;
    .form-group label{
        display:block;
        margin-bottom:8px;
        font-size:14px;
        text-transform:uppercase;
        letter-spacing:0.5px;

    }
    .form-group label.required::after{
        content:'*';
        color:var(--danger);
        margin-left:4px;
    }
    .form-group input{
        width:100%;
        padding:14px 16px;
        border:2px solid var(--primary-light);
        border-radius: 10px
        font-size:15px;
        transition:all 0.3s ease;
        background:var(--white);
        color:var(--text);
    }
    .form-group input:focus{
        border-color:var(--primary);
        outline:none;
        box-shadow: 0 0 0 3px rgba(157,123,216,0.1);
    }
    .form-group input::placeholder{
        color:var(--text-light);
        opacity:0.7;


    }
    .input-with-icon{
        position:relative;
    }
    .input-icon {
        position:absolute;
        left:15px;
        top:50%;
        transform:translateY(-50%);
        color:var(--primary);
        font-size:18px;

    }
    .input-with-icon input{
        padding-left:45px;
    }
    .password-toggle{
        position:absolute;
        right:15px;
        top:50%;
        transform:translateY(-50%);
        color:var(--primary);
        font-size:18px;
        cursor:pointer;
        font-size:18px;

    }
    .password-toggle:hover{
        color:var(--primary-dark);
    }
.password-strength{
    margin-top:8px;
    height:4px;
    border-radius: 4px;
    background:var(--border);
    overflow:hidden;
}
.password-strength-meter{
    height:100%;
    width:0%;
    background:var(--primary);
    transition:width 0.3s ease;
}
.register button{
    width:100%;
    padding:14px;
    background:var(--primary);
    color:var(--white);
    border:none;
    border-radius:10px;
    font-size:16px;
    cursor:pointer;
    transition:all 0.3s ease;
}
.register button:hover{
    background:var(--primary-dark);
    // box-shadow: 0 4px 8px rgba(0,0,0,0.1);rh2
    
}