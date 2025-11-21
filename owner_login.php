<?php
session_start();
require 'db_connect.php';

// Redirect if already logged in
if (isset($_SESSION['owner_id'])) {
    header("Location: owner_dashboard.php");
    exit;
}

$error = '';
$success = '';

// Check for success message from password reset
if (isset($_GET['success']) && $_GET['success'] === 'password_reset') {
    $success = 'Password has been updated successfully! You can now login with your new password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_username = trim($_POST['username']);
    $login_password = trim($_POST['password']);

    if (empty($login_username) || empty($login_password)) {
        $error = "Please enter both username and password.";
    } else {
        if ($pdo === null) {
            $error = "Database connection failed. Please contact administrator.";
        } else {
            try {
                // Check property_owners table
                $stmt = $pdo->prepare("SELECT * FROM property_owners WHERE (username = ? OR email = ?) AND status = 'active'");
                $stmt->execute([$login_username, $login_username]);
                $owner = $stmt->fetch();

                if ($owner) {
                    if (password_verify($login_password, $owner['password'])) {
                        // Initialize session
                        $_SESSION['owner_id'] = $owner['id'];
                        $_SESSION['owner_username'] = $owner['username'];
                        $_SESSION['owner_name'] = $owner['first_name'] . ' ' . $owner['last_name'];
                        $_SESSION['owner_email'] = $owner['email'];
                        $_SESSION['owner_login_time'] = time();
                        
                        // Update last login
                        $updateStmt = $pdo->prepare("UPDATE property_owners SET last_login = NOW() WHERE id = ?");
                        $updateStmt->execute([$owner['id']]);
                        
                        // Redirect to owner dashboard
                        header("Location: owner_dashboard.php");
                        exit;
                    } else {
                        $error = "Invalid username or password.";
                    }
                } else {
                    $error = "Account not found or inactive. Please check your credentials.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>Property Owner Login - TMCR & GIS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 1s ease-in-out;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('dist/img/office.png') no-repeat center center;
            background-size: cover;
            opacity: 0.3;
            z-index: -1;
            animation: none !important;
            transform: none !important;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            animation: slideInLeft 0.8s ease-out;
        }

        .back-button:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .login-container {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 450px;
            margin: 20px;
            animation: slideInUp 0.8s ease-out 0.2s both;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }

        .login-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            padding: 40px 30px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .login-header h1 {
            margin: 0 0 10px 0;
            font-size: 28px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .login-header p {
            margin: 0;
            color: #666;
            font-size: 16px;
        }
        
        .login-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
            position: relative;
            animation: fadeInUp 0.6s ease-out both;
        }

        .form-group:nth-child(1) { animation-delay: 0.4s; }
        .form-group:nth-child(2) { animation-delay: 0.6s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            color: #007bff;
            font-size: 16px;
            z-index: 2;
        }
        
        .form-control {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            color: #333;
            outline: none;
        }
        
        .form-control::placeholder {
            color: #999;
        }
        
        .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            background: #ffffff;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            color: #007bff;
            cursor: pointer;
            font-size: 16px;
            z-index: 2;
            transition: color 0.3s ease;
        }

        .password-toggle:hover {
            color: #0056b3;
        }
        
        .btn-login {
            width: 100%;
            padding: 15px 24px;
            background:  #007bff;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            animation: fadeInUp 0.6s ease-out 0.8s both;
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            background:rgb(80, 145, 213);
            transform: translateY(-2px) scale(1.02);
            box-shadow:  #007bff;
        }
        
        .btn-login:active {
            transform: translateY(0) scale(0.98);
        }
        
        .error-message {
            background: rgba(220, 53, 69, 0.2);
            color: #ff6b6b;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            border: 1px solid rgba(220, 53, 69, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.5s ease-out;
        }

        .success-message {
            background: rgba(40, 167, 69, 0.2);
            color: #28a745;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
            border: 1px solid rgba(40, 167, 69, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.5s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .forgot-password-link {
            text-align: center;
            margin-top: 20px;
        }

        .forgot-password-link a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .forgot-password-link a:hover {
            color: #007bff;
            transform: translateY(-2px);
        }
        
        .signup-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
            font-size: 14px;
        }
        
        .signup-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .signup-link a:hover {
            color:rgb(61, 139, 223);
            text-decoration: underline;
        }

        .user-type-toggle {
            text-align: center;
            margin-bottom: 20px;
        }

        .user-type-toggle a {
            color: #666;
            text-decoration: none;
            font-size: 13px;
            transition: color 0.3s ease;
        }

        .user-type-toggle a:hover {
            color: #007bff;
        }
        
        @media (max-width: 480px) {
            .login-container {
                margin: 10px;
            }
            
            .login-body {
                padding: 20px;
            }
            
            .login-header {
                padding: 30px 20px 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Back Button -->
    <a href="index.php" class="back-button">
        <i class="fas fa-arrow-left"></i>
        <span>Back to Home</span>
    </a>

    <div class="login-container">
        <div class="login-header">
            <h1><i class="fas fa-home"></i> Property Owner Login</h1>
            <p>Access your property information and tax records</p>
        </div>

        <div class="login-body">
            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" class="form-control" name="username" 
                               placeholder="Username or Email" required>
                    </div>
                </div>

                <div class="form-group">
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" class="form-control" name="password" 
                               placeholder="Password" required>
                        <span class="password-toggle" onclick="togglePasswordVisibility(this)">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>Sign In</span>
                </button>
            </form>

            <div class="forgot-password-link">
                <a href="forgot_password_owner.php">
                    <i class="fas fa-key"></i> Forgot Password?
                </a>
            </div>

            <div class="signup-link">
                Don't have an account? <a href="owner_signup.php">Register here</a>
            </div>

            <div class="user-type-toggle">
                <a href="login.php">Admin Login</a>
            </div>
        </div>
    </div>

    <script>
        function togglePasswordVisibility(icon) {
            const input = icon.previousElementSibling;
            const eyeIcon = icon.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
