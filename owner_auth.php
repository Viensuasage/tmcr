<?php
session_start();

// Check if user wants to logout and start fresh
if (isset($_GET['fresh']) && $_GET['fresh'] == '1') {
    // Clear all sessions to start fresh
    session_destroy();
    session_start();
}

// Redirect if already logged in as owner (only if not starting fresh)
if (isset($_SESSION['owner_id']) && !isset($_GET['fresh'])) {
    header("Location: owner_dashboard.php");
    exit;
}

// Redirect if already logged in as admin (only if not starting fresh)
if (isset($_SESSION['user_id']) && !isset($_GET['fresh'])) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <title>Property Owner - Login or Sign Up</title>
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
            animation: backgroundZoom 20s ease-in-out infinite;
        }

        @keyframes backgroundZoom {
            0%, 100% {
                background-size: 110% 110%;
                transform: scale(1);
            }
            50% {
                background-size: 120% 120%;
                transform: scale(1.05);
            }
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
        
        .auth-container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 800px;
            margin: 20px;
            animation: slideInUp 0.8s ease-out 0.2s both;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }

        .auth-container:hover {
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
        
        .auth-header {
            padding: 40px 40px 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .auth-header h1 {
            margin: 0 0 10px 0;
            font-size: 32px;
            font-weight: 600;
            color: white;
        }
        
        .auth-header p {
            margin: 0;
            color: rgba(255, 255, 255, 0.8);
            font-size: 16px;
        }
        
        .auth-body {
            padding: 40px;
        }
        
        .auth-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .auth-option {
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            animation: fadeInUp 0.6s ease-out both;
        }

        .auth-option:nth-child(1) { animation-delay: 0.4s; }
        .auth-option:nth-child(2) { animation-delay: 0.6s; }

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

        .auth-option:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .option-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            color: white;
            transition: all 0.3s ease;
        }

        .option-icon.login {
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .option-icon.signup {
            background: linear-gradient(135deg, #007bff, #0056b3);
        }
        
        .auth-option:hover .option-icon {
            transform: scale(1.1);
        }
        
        .option-title {
            font-size: 24px;
            font-weight: 600;
            color: white;
            margin-bottom: 10px;
        }
        
        .option-description {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.5;
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: 30px 0;
            color: rgba(255, 255, 255, 0.5);
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .divider span {
            padding: 0 20px;
            font-size: 14px;
            font-weight: 500;
        }

        .admin-link {
            text-align: center;
            margin-top: 30px;
        }

        .admin-link a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .admin-link a:hover {
            color: white;
        }
        
        @media (max-width: 768px) {
            .auth-options {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .auth-container {
                margin: 10px;
            }
            
            .auth-body {
                padding: 20px;
            }
            
            .auth-header {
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

    <div class="auth-container">
        <div class="auth-header">
            <h1><i class="fas fa-home"></i> Property Owner Portal</h1>
            <p>Welcome to the TMCR & GIS Property Owner Portal</p>
            <p style="font-size: 14px; margin-top: 10px; color: rgba(255,255,255,0.6);">
                Choose an option below to continue
            </p>
            <?php if (isset($_SESSION['owner_id']) || isset($_SESSION['user_id'])): ?>
                <div style="margin-top: 15px; padding: 10px; background: rgba(255,255,255,0.1); border-radius: 8px; font-size: 12px;">
                    <i class="fas fa-info-circle mr-2"></i>
                    You are currently logged in. 
                    <a href="owner_logout.php" style="color: #ff6b6b; text-decoration: underline;">Logout</a> to switch accounts.
                </div>
            <?php endif; ?>
        </div>

        <div class="auth-body">
            <div class="auth-options">
                <a href="owner_login.php" class="auth-option">
                    <div class="option-icon login">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <div class="option-title">Login</div>
                    <div class="option-description">
                        Already have an account? Sign in to access your property dashboard, view tax records, and manage your properties.
                    </div>
                </a>

                <a href="owner_signup.php" class="auth-option">
                    <div class="option-icon signup">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="option-title">Sign Up</div>
                    <div class="option-description">
                        New to the system? Create your account to register your properties, access online services, and view your dashboard.
                    </div>
                </a>
            </div>

            <div class="divider">
                <span>or</span>
            </div>

            <div class="admin-link">
                <a href="login.php">
                    <i class="fas fa-user-shield"></i>
                    Admin Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
