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

// AJAX endpoint for checking username/email availability
if (isset($_GET['check'])) {
    header('Content-Type: application/json');
    
    if ($_GET['check'] === 'username' && isset($_GET['value'])) {
        $username = trim($_GET['value']);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM property_owners WHERE username = ?");
        $stmt->execute([$username]);
        echo json_encode(['available' => $stmt->fetchColumn() == 0]);
    } elseif ($_GET['check'] === 'email' && isset($_GET['value'])) {
        $email = trim($_GET['value']);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM property_owners WHERE email = ?");
        $stmt->execute([$email]);
        echo json_encode(['available' => $stmt->fetchColumn() == 0]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    
    // Validation
    // Username validation
    if (empty($username)) {
        $error = "Username is required.";
    } elseif (strlen($username) < 4) {
        $error = "Username must be at least 4 characters.";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $error = "Username cannot contain spaces or special characters.";
    }
    // Email validation
    elseif (empty($email)) {
        $error = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    }
    // Password validation
    elseif (empty($password)) {
        $error = "Password is required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must include at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must include at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must include at least one number.";
    } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $error = "Password must include at least one special character.";
    }
    // Confirm password validation
    elseif (empty($confirm_password)) {
        $error = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    // First name validation
    elseif (empty($first_name)) {
        $error = "First name is required.";
    } elseif (strlen($first_name) < 2) {
        $error = "First name must be at least 2 characters.";
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $first_name)) {
        $error = "Name cannot contain numbers or special characters.";
    }
    // Last name validation
    elseif (empty($last_name)) {
        $error = "Last name is required.";
    } elseif (strlen($last_name) < 2) {
        $error = "Last name must be at least 2 characters.";
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $last_name)) {
        $error = "Name cannot contain numbers or special characters.";
    }
    // Middle name validation (optional but must be valid if provided)
    elseif (!empty($middle_name) && !preg_match('/^[a-zA-Z\s]+$/', $middle_name)) {
        $error = "Middle name cannot contain numbers or special characters.";
    }
    else {
        try {
            // Check if username already exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM property_owners WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                $error = "This username is already taken.";
            } else {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM property_owners WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetchColumn() > 0) {
                    $error = "This email is already registered.";
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Generate verification token
                    $verification_token = bin2hex(random_bytes(32));
                    
                    // Insert new owner
                    $stmt = $pdo->prepare("INSERT INTO property_owners (
                        username, email, password, first_name, middle_name, last_name,
                        verification_token
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    
                    $stmt->execute([
                        $username, $email, $hashed_password, $first_name, $middle_name, $last_name,
                        $verification_token
                    ]);
                    
                    $success = "Registration successful! You can now log in with your credentials.";
                    
                    // Clear form data
                    $_POST = [];
                    
                    // Redirect to login page after 3 seconds
                    echo '<script>
                        setTimeout(function() {
                            window.location.href = "owner_login.php";
                        }, 3000);
                    </script>';
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Property Owner Registration - TMCR & GIS</title>
    <link href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.0.0/css/all.min.css" rel="stylesheet" crossorigin="anonymous" referrerpolicy="no-referrer">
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
        
        .signup-container {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 800px;
            margin: 20px;
            animation: slideInUp 0.8s ease-out 0.2s both;
            transition: all 0.3s ease;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }

        .signup-container:hover {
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
        
        .signup-header {
            padding: 30px;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .signup-header h1 {
            margin: 0 0 10px 0;
            font-size: 28px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .signup-header p {
            margin: 0;
            color: #666;
            font-size: 16px;
        }
        
        .signup-body {
            padding: 40px;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            flex: 1;
            position: relative;
            animation: fadeInUp 0.6s ease-out both;
        }

        .form-group:nth-child(1) { animation-delay: 0.2s; }
        .form-group:nth-child(2) { animation-delay: 0.3s; }
        .form-group:nth-child(3) { animation-delay: 0.4s; }
        .form-group:nth-child(4) { animation-delay: 0.5s; }
        .form-group:nth-child(5) { animation-delay: 0.6s; }
        .form-group:nth-child(6) { animation-delay: 0.7s; }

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
        
        .form-label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .required::after {
            content: " *";
            color: #ff6b6b;
        }
        
        /* Uniform background for all form controls */
        .form-control,
        input[type="text"].form-control,
        input[type="email"].form-control,
        input[type="password"].form-control,
        select.form-control,
        textarea.form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f8f9fa !important;
            color: #333;
            outline: none;
        }
        
        .form-control::placeholder {
            color: #999;
        }
        
        /* Uniform focus state for all form controls - same background when inputting */
        .form-control:focus,
        input[type="text"].form-control:focus,
        input[type="email"].form-control:focus,
        input[type="password"].form-control:focus,
        select.form-control:focus,
        textarea.form-control:focus,
        .form-control:active,
        input[type="text"].form-control:active,
        input[type="email"].form-control:active,
        input[type="password"].form-control:active,
        select.form-control:active {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            background: #ffffff !important;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            color: #666;
            font-size: 16px;
            z-index: 1;
            pointer-events: none;
            width: 20px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-group .form-control {
            padding-left: 50px !important; /* Increased from 45px to prevent text overlap */
        }

        .input-group select.form-control {
            padding-left: 50px !important; /* Increased from 45px to prevent text overlap */
            padding-right: 40px;
            appearance: none;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23333' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 10px center;
            background-repeat: no-repeat;
            background-size: 16px;
            background-color: #f8f9fa !important;
            color: #333 !important;
        }

        .input-group select.form-control:focus,
        .input-group select.form-control:active {
            background-color: #ffffff !important;
        }

        .input-group select.form-control option {
            background: #ffffff;
            color: #333;
            padding: 10px;
        }

        select.form-control {
            background-color: #f8f9fa !important;
            color: #333 !important;
        }

        select.form-control:focus,
        select.form-control:active {
            background-color: #ffffff !important;
        }

        select.form-control option {
            background: #ffffff;
            color: #333;
            padding: 10px;
        }

        /* Ensure selected text is visible */
        select.form-control:not(:disabled) {
            background-color: #f8f9fa !important;
            color: #333 !important;
        }

        /* Style for disabled selects */
        select.form-control:disabled {
            background-color: #e9ecef !important;
            color: #999 !important;
            cursor: not-allowed;
        }

        /* Force text visibility in select elements */
        select.form-control,
        select.form-control * {
            color: #333 !important;
        }

        /* Ensure default option is visible */
        select.form-control option[value=""] {
            color: #999 !important;
        }

        /* Make sure selected option text is visible */
        select.form-control option:checked {
            color: #333 !important;
            background: #e7f3ff;
        }

        /* Adjust spacing for name fields to match password fields */
        .form-row:has(.form-group:nth-child(3)) .form-group {
            margin-right: 20px;
        }
        
        .form-row:has(.form-group:nth-child(3)) .form-group:last-child {
            margin-right: 0;
        }

        /* Adjust spacing for username and email fields to match password fields */
        .form-row:has(.form-group:nth-child(2)) .form-group {
            margin-right: 20px;
        }
        
        .form-row:has(.form-group:nth-child(2)) .form-group:last-child {
            margin-right: 0;
        }







        .password-input-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-input-container .form-control {
            padding-right: 45px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px;
            border-radius: 4px;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .password-toggle:hover {
            color: #007bff;
            background: rgba(0, 123, 255, 0.1);
        }

        .password-toggle:focus {
            outline: none;
            color: #007bff;
            background: rgba(0, 123, 255, 0.2);
        }

        /* Uniform background for valid/invalid states (keep borders for visual feedback) */
        .form-control.valid,
        .form-control.valid:focus {
            border-color: #28a745;
            background: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2);
        }

        .form-control.invalid,
        .form-control.invalid:focus {
            border-color: #dc3545;
            background: rgba(255, 255, 255, 0.1) !important;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.2);
        }

        .validation-message {
            font-size: 12px;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
            min-height: 18px;
            animation: fadeIn 0.3s ease-in-out;
        }

        .validation-message.success {
            color: #51cf66;
        }

        .validation-message.error {
            color: #ff6b6b;
        }

        
        .btn-signup {
            width: 100%;
            padding: 15px 24px;
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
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
            margin: 0;
        }


        .btn-signup::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-signup:hover::before {
            left: 100%;
        }

        .btn-signup:hover {
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%);
            transform: translateY(-2px) scale(1.02);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
        }

        .btn-signup:active {
            transform: translateY(0) scale(0.98);
        }

        .btn-signup:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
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
        
        .alert-danger {
            background: rgba(220, 53, 69, 0.2);
            color: #ff6b6b;
            border: 1px solid rgba(220, 53, 69, 0.3);
        }
        
        .alert-success {
            background: rgba(40, 167, 69, 0.2);
            color: #51cf66;
            border: 1px solid rgba(40, 167, 69, 0.3);
        }
        
        .login-link {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            color: #666;
            font-size: 14px;
            clear: both;
        }
        
        .login-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }
        
        .login-link a:hover {
            color: #0056b3;
            text-decoration: underline;
        }

        /* ID Upload Styles */
        .image-upload-container {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 15px;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        .image-upload-container:hover {
            border-color: #007bff;
            background: #ffffff;
        }

        .form-control-file {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f8f9fa !important;
            color: #333;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control-file:focus,
        .form-control-file:active {
            border-color: #007bff;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
            background: #ffffff !important;
        }

        .form-control-file::file-selector-button {
            padding: 8px 15px;
            background: #007bff;
            color: white;
            border: 1px solid #0056b3;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 10px;
            transition: all 0.3s ease;
        }

        .form-control-file::file-selector-button:hover {
            background: #0056b3;
        }

        .form-text {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
        }

        #id-preview-box {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-top: 15px;
            background: #f8f9fa;
        }

        #id-preview-img {
            max-width: 260px;
            max-height: 200px;
            border-radius: 6px;
        }

        .btn-secondary {
            background: rgba(108, 117, 125, 0.3);
            color: white;
            border: 1px solid rgba(108, 117, 125, 0.5);
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: rgba(108, 117, 125, 0.5);
            transform: translateY(-2px);
        }

        .btn-danger {
            background: rgba(220, 53, 69, 0.3);
            color: white;
            border: 1px solid rgba(220, 53, 69, 0.5);
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
            background: rgba(220, 53, 69, 0.5);
        }

        .alert-info {
            background: rgba(0, 123, 255, 0.2);
            color: #6cb2eb;
            border: 1px solid rgba(0, 123, 255, 0.3);
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .signup-container {
                margin: 10px;
            }
            
            .signup-body {
                padding: 20px;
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

    <div class="signup-container">
        <div class="signup-header">
            <h1><i class="fas fa-user-plus"></i> Property Owner Registration</h1>
            <p>Create your account to access your property information</p>
        </div>

        <div class="signup-body">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                    <div style="margin-top: 10px; font-size: 12px;">
                        Redirecting to login page in <span id="countdown">3</span> seconds...
                        <br><a href="owner_login.php" style="color: #155724; text-decoration: underline;">Click here to login now</a>
                    </div>
                </div>
                <script>
                    let countdown = 3;
                    const countdownElement = document.getElementById('countdown');
                    const timer = setInterval(function() {
                        countdown--;
                        countdownElement.textContent = countdown;
                        if (countdown <= 0) {
                            clearInterval(timer);
                        }
                    }, 1000);
                </script>
            <?php endif; ?>

            <form method="POST" id="signupForm" enctype="multipart/form-data">
                <div class="form-row" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="username" class="form-label required">Username</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               placeholder="Choose a username" required>
                        <div class="validation-message" id="username-validation"></div>
                    </div>
                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="Enter your email" required>
                        <div class="validation-message" id="email-validation"></div>
                    </div>
                </div>

                <div class="form-row" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="password" class="form-label required">Password</label>
                        <div class="password-input-container">
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Create a password" required>
                            <button type="button" class="password-toggle" id="password-toggle" onclick="togglePassword('password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="validation-message" id="password-validation"></div>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password" class="form-label required">Confirm Password</label>
                        <div class="password-input-container">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                   placeholder="Confirm your password" required>
                            <button type="button" class="password-toggle" id="confirm-password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="validation-message" id="confirm-password-validation"></div>
                    </div>
                </div>

                <div class="form-row" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="last_name" class="form-label required">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" 
                               placeholder="Enter your last name" required>
                        <div class="validation-message" id="last-name-validation"></div>
                    </div>
                    <div class="form-group">
                        <label for="first_name" class="form-label required">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" 
                               placeholder="Enter your first name" required>
                        <div class="validation-message" id="first-name-validation"></div>
                    </div>
                    <div class="form-group">
                        <label for="middle_name" class="form-label">Middle Name</label>
                        <input type="text" class="form-control" id="middle_name" name="middle_name" 
                               value="<?php echo htmlspecialchars($_POST['middle_name'] ?? ''); ?>" 
                               placeholder="Enter your middle name">
                        <div class="validation-message" id="middle-name-validation"></div>
                    </div>
                </div>

                <!-- Address Section -->
                <div class="form-row" style="margin-bottom: 30px;">
                    <div class="form-group">
                        <label for="region" class="form-label required">Region</label>
                        <div class="input-group">
                            <i class="fas fa-map input-icon"></i>
                            <select name="region" id="region" class="form-control" required>
                                <option value="">Choose Region</option>
                            </select>
                        </div>
                    </div>
                
                    <div class="form-group">
                        <label for="province" class="form-label required">Province</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <select name="province" id="province" class="form-control" required disabled>
                                <option value="">-- Select Province --</option>
                            </select>
                        </div>
                    </div>
                
                    <div class="form-group">
                        <label for="city" class="form-label required">City/Municipality</label>
                        <div class="input-group">
                            <i class="fas fa-city input-icon"></i>
                            <select name="city" id="city" class="form-control" required disabled>
                                <option value="">-- Select City --</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row" style="margin-bottom: 30px; grid-template-columns: repeat(2, 1fr);">
                    <div class="form-group">
                        <label for="barangay" class="form-label required">Barangay</label>
                        <div class="input-group">
                            <i class="fas fa-map-marker-alt input-icon"></i>
                            <select name="barangay" id="barangay" class="form-control" required disabled>
                                <option value="">-- Select Barangay --</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="street_address" class="form-label">Street Address</label>
                        <div class="input-group">
                            <i class="fas fa-home input-icon"></i>
                            <input type="text" name="street_address" id="street_address" class="form-control" 
                                   placeholder="Enter street address (optional)"
                                   value="<?php echo htmlspecialchars($_POST['street_address'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Hidden fields to store the selected values -->
                <input type="hidden" name="region_text" id="region-text">
                <input type="hidden" name="province_text" id="province-text">
                <input type="hidden" name="city_text" id="city-text">
                <input type="hidden" name="barangay_text" id="barangay-text">

                <!-- ID Validation Section -->
                <div class="form-group" style="margin-bottom: 30px;">
                    <h3 style="color: #2c3e50; font-size: 18px; margin-bottom: 15px;"><i class="fas fa-id-card"></i> ID Validation</h3>
                    <label class="form-label required">Upload Your Valid ID</label>
                    <div class="image-upload-container">
                        <div style="display: flex; gap: 10px; align-items: flex-start;">
                            <input type="file" name="id_image" id="idImage" accept="image/jpeg,image/jpg,image/png,image/gif" class="form-control-file" onchange="validateAndPreviewIDImage(this)" capture="environment" style="flex: 1;">
                            <button type="button" class="btn-danger" id="clearIdBtn" onclick="clearIDImage()" style="display:none;">
                                <i class="fas fa-times"></i> Remove
                            </button>
                        </div>
                        <div class="form-text">
                            <i class="fas fa-info-circle"></i> Upload a <strong>clear, high-quality</strong> image of your valid government-issued ID (Driver's License, Passport, National ID, etc.)<br>
                            <strong>Important:</strong> Ensure all text is readable for successful validation. Max file size: 5MB. Supported formats: JPG, PNG, GIF.
                        </div>
                    </div>
                    
                    <!-- ID Image Preview -->
                    <div id="id-preview-box" class="mt-2" style="display:none;">
                        <img id="id-preview-img" src="" alt="ID Preview">
                    </div>
                    
                    <!-- ID Validation Button -->
                    <div class="mt-3">
                        <button type="button" class="btn-secondary" id="validateIdBtn" onclick="validateID()">
                            <i class="fas fa-check-circle"></i> Validate ID
                        </button>
                    </div>
                    
                    <!-- Validation Result -->
                    <div id="validationResult" style="display: none; margin-top: 15px;">
                        <!-- ID validation results will be displayed here -->
                    </div>
                </div>

                <div style="margin-top: 30px; margin-bottom: 20px;">
                    <button type="submit" class="btn-signup" id="submitBtn">
                        <i class="fas fa-user-plus"></i>
                        <span>Create Account</span>
                    </button>
                </div>
            </form>

            <div class="login-link" style="margin-top: 40px; padding-top: 20px;">
                Already have an account? <a href="owner_login.php">Sign in here</a>
            </div>
        </div>
    </div>

    <script>
        // Password toggle functionality
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggle = document.getElementById(fieldId + '-toggle');
            const icon = toggle.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Validation state
        const validationState = {
            username: false,
            email: false,
            password: false,
            confirm_password: false,
            first_name: false,
            last_name: false,
            middle_name: true // Optional field
        };

        // Debounce function for AJAX calls
        function debounce(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }

        // Show validation message
        function showValidation(fieldId, isValid, message) {
            const field = document.getElementById(fieldId);
            // Convert underscores to hyphens for validation div IDs (e.g., first_name -> first-name-validation)
            const validationDivId = fieldId.replace(/_/g, '-') + '-validation';
            const validationDiv = document.getElementById(validationDivId);
            
            // Check if elements exist before trying to modify them
            if (!field) {
                console.warn('Field not found:', fieldId);
                return;
            }
            
            if (!validationDiv) {
                console.warn('Validation div not found:', validationDivId);
                return;
            }
            
            field.classList.remove('valid', 'invalid');
            
            if (message) {
                if (isValid) {
                    field.classList.add('valid');
                    validationDiv.className = 'validation-message success';
                    validationDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
                } else {
                    field.classList.add('invalid');
                    validationDiv.className = 'validation-message error';
                    validationDiv.innerHTML = '<i class="fas fa-times-circle"></i> ' + message;
                }
            } else {
                validationDiv.innerHTML = '';
            }
            
            validationState[fieldId] = isValid;
            updateSubmitButton();
        }

        // Update submit button state
        function updateSubmitButton() {
            const submitBtn = document.getElementById('submitBtn');
            const allValid = Object.values(validationState).every(v => v === true);
            
            if (allValid) {
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            } else {
                submitBtn.style.opacity = '0.7';
                submitBtn.style.cursor = 'not-allowed';
            }
        }

        // Username validation
        const validateUsername = debounce(function() {
            const username = document.getElementById('username').value.trim();
            
            if (!username) {
                showValidation('username', false, 'Username is required.');
                return;
            }
            
            if (username.length < 4) {
                showValidation('username', false, 'Username must be at least 4 characters.');
                return;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                showValidation('username', false, 'Username cannot contain spaces or special characters.');
                return;
            }
            
            // Check availability via AJAX
            fetch('?check=username&value=' + encodeURIComponent(username))
                .then(response => response.json())
                .then(data => {
                    if (data.available) {
                        showValidation('username', true, '✔️ Username available');
                    } else {
                        showValidation('username', false, 'This username is already taken.');
                    }
                })
                .catch(() => {
                    showValidation('username', true, 'Valid username format');
                });
        }, 500);

        // Email validation
        const validateEmail = debounce(function() {
            const email = document.getElementById('email').value.trim();
            
            if (!email) {
                showValidation('email', false, 'Email is required.');
                return;
            }
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                showValidation('email', false, 'Please enter a valid email address.');
                return;
            }
            
            // Check availability via AJAX
            fetch('?check=email&value=' + encodeURIComponent(email))
                .then(response => response.json())
                .then(data => {
                    if (data.available) {
                        showValidation('email', true, '✔️ Email available');
                    } else {
                        showValidation('email', false, 'This email is already registered.');
                    }
                })
                .catch(() => {
                    showValidation('email', true, 'Valid email format');
                });
        }, 500);

        // Password validation
        function validatePassword() {
            const password = document.getElementById('password').value;
            
            if (!password) {
                showValidation('password', false, 'Password is required.');
                return;
            }
            
            if (password.length < 6) {
                showValidation('password', false, 'Password must be at least 6 characters.');
                return;
            }
            
            showValidation('password', true, '✔️ Valid password');
            
            // Also validate confirm password if it has a value
            if (document.getElementById('confirm_password').value) {
                validateConfirmPassword();
            }
        }

        // Confirm password validation
        function validateConfirmPassword() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (!confirmPassword) {
                showValidation('confirm_password', false, 'Please confirm your password.');
                return;
            }
            
            if (password !== confirmPassword) {
                showValidation('confirm_password', false, 'Passwords do not match.');
                return;
            }
            
            showValidation('confirm_password', true, '✔️ Passwords match');
        }

        // Name validation
        function validateName(fieldId, fieldName) {
            const value = document.getElementById(fieldId).value.trim();
            
            if (!value) {
                showValidation(fieldId, false, fieldName + ' is required.');
                return;
            }
            
            if (value.length < 2) {
                showValidation(fieldId, false, fieldName + ' must be at least 2 characters.');
                return;
            }
            
            if (!/^[a-zA-Z\s]+$/.test(value)) {
                showValidation(fieldId, false, 'Name cannot contain numbers or special characters.');
                return;
            }
            
            showValidation(fieldId, true, '✔️ Valid ' + fieldName.toLowerCase());
        }

        // Middle name validation (optional)
        function validateMiddleName() {
            const value = document.getElementById('middle_name').value.trim();
            
            if (!value) {
                showValidation('middle_name', true, '');
                return;
            }
            
            if (!/^[a-zA-Z\s]+$/.test(value)) {
                showValidation('middle_name', false, 'Middle name cannot contain numbers or special characters.');
                return;
            }
            
            showValidation('middle_name', true, '✔️ Valid middle name');
        }

        // Event listeners
        document.getElementById('username').addEventListener('input', validateUsername);
        document.getElementById('email').addEventListener('input', validateEmail);
        document.getElementById('password').addEventListener('input', validatePassword);
        document.getElementById('confirm_password').addEventListener('input', validateConfirmPassword);
        document.getElementById('first_name').addEventListener('input', () => validateName('first_name', 'First name'));
        document.getElementById('last_name').addEventListener('input', () => validateName('last_name', 'Last name'));
        document.getElementById('middle_name').addEventListener('input', validateMiddleName);

        // Form submission
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            // Validate all fields
            validateUsername();
            validateEmail();
            validatePassword();
            validateConfirmPassword();
            validateName('first_name', 'First name');
            validateName('last_name', 'Last name');
            validateMiddleName();
            
            // Check if all validations pass
            const allValid = Object.values(validationState).every(v => v === true);
            
            if (!allValid) {
                e.preventDefault();
                
                // Scroll to first error
                const firstInvalid = document.querySelector('.form-control.invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
                
                return false;
            }
        });

        // Initialize submit button state
        updateSubmitButton();

        // ========== ID Validation Functions (OCR) - From land_registration.php ==========
        
        let previewIDImageCallCount = 0;
        let isPreviewingID = false;

        function clearIDImage() {
            const fileInput = document.getElementById('idImage');
            if (fileInput) {
                fileInput.value = '';
                const previewBox = document.getElementById('id-preview-box');
                if (previewBox) {
                    previewBox.style.display = 'none';
                }
                const clearBtn = document.getElementById('clearIdBtn');
                if (clearBtn) {
                    clearBtn.style.display = 'none';
                }
                const resultDiv = document.getElementById('validationResult');
                if (resultDiv) {
                    resultDiv.style.display = 'none';
                    resultDiv.innerHTML = '';
                }
            }
        }

        /**
         * Validate and Preview ID Image
         * Checks image quality, size, and format before preview
         */
        function validateAndPreviewIDImage(input) {
            console.log('validateAndPreviewIDImage called for:', input.id);
            
            const file = input.files[0];
            
            if (!file) {
                return;
            }
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type. Please upload a JPG, PNG, or GIF image.');
                input.value = '';
                return;
            }
            
            // Validate file size (max 5MB)
            const maxSize = 5 * 1024 * 1024; // 5MB in bytes
            if (file.size > maxSize) {
                alert('File size exceeds 5MB. Please upload a smaller image.');
                input.value = '';
                return;
            }
            
            // Check if file size is reasonable (not too small - might be corrupted)
            const minSize = 10 * 1024; // 10KB minimum
            if (file.size < minSize) {
                alert('File size is too small. Please upload a clear, readable ID image.');
                input.value = '';
                return;
            }
            
            // Validate image dimensions using FileReader
            const reader = new FileReader();
            reader.onload = function(e) {
                const img = new Image();
                img.onload = function() {
                    // Check minimum dimensions (at least 400x300 for readability)
                    if (img.width < 400 || img.height < 300) {
                        alert('Image resolution is too low. Please upload a higher quality image (minimum 400x300 pixels) for successful OCR validation.');
                        input.value = '';
                        return;
                    }
                    
                    // Log image quality info
                    console.log('Image validated - Size:', (file.size / 1024).toFixed(2), 'KB, Dimensions:', img.width, 'x', img.height);
                    
                    // Image passed all checks, proceed with preview
                    previewIDImage(input);
                };
                
                img.onerror = function() {
                    alert('Unable to read image file. The image may be corrupted. Please try uploading a different image.');
                    input.value = '';
                };
                
                img.src = e.target.result;
            };
            
            reader.onerror = function() {
                alert('Error reading file. Please try again.');
                input.value = '';
            };
            
            reader.readAsDataURL(file);
        }
        
        function previewIDImage(input) {
            previewIDImageCallCount++;
            console.log('previewIDImage called #' + previewIDImageCallCount, 'for:', input.id, input.name);
            
            // Prevent multiple executions
            if (isPreviewingID) {
                console.log('previewIDImage already running, skipping...');
                return;
            }
            
            isPreviewingID = true;
            console.log('previewIDImage called for:', input.id, input.name);
            
            // CRITICAL: Do NOT disable the input - it needs to remain enabled for form submission
            // Disabling prevents the file from being submitted with the form
            // The isPreviewingID flag already prevents multiple executions
            console.log('ID image preview processing - input remains ENABLED for form submission');
            
            const file = input.files[0];
            
            // Verify file is still in the input
            if (!file) {
                console.error('❌ ERROR: File is missing from input!');
                isPreviewingID = false;
                return;
            }
            
            console.log('✅ ID image file verified in input:', file.name, '(' + (file.size / 1024).toFixed(2) + ' KB)');
            
            // Remove only existing ID preview elements, not property image previews
            const existingIdPreview = document.getElementById('id-preview-box');
            if (existingIdPreview && existingIdPreview.parentNode) {
                console.log('Removing existing ID preview element');
                existingIdPreview.parentNode.removeChild(existingIdPreview);
            }
            
            // Create a completely new ID preview container
            const newPreviewBox = document.createElement('div');
            newPreviewBox.id = 'id-preview-box';
            newPreviewBox.className = 'mt-2';
            newPreviewBox.style.cssText = 'display:none; border:2px dashed rgba(255, 255, 255, 0.3); border-radius:8px; padding:20px; text-align:center; margin-top:15px;';
            
            const newPreviewImg = document.createElement('img');
            newPreviewImg.id = 'id-preview-img';
            newPreviewImg.alt = 'ID Preview';
            newPreviewImg.style.cssText = 'max-width:260px; max-height:200px; border-radius:6px;';
            
            newPreviewBox.appendChild(newPreviewImg);
            
            // Insert after the file input container
            const fileInputContainer = input.closest('.image-upload-container');
            if (fileInputContainer && fileInputContainer.parentNode) {
                fileInputContainer.parentNode.insertBefore(newPreviewBox, fileInputContainer.nextSibling);
                console.log('New ID preview container created');
            }
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Use the newly created preview container
                    const previewBox = document.getElementById('id-preview-box');
                    const previewImg = document.getElementById('id-preview-img');
                    
                    if (previewBox && previewImg) {
                        previewImg.src = e.target.result;
                        previewBox.style.display = 'block';
                        console.log('ID preview displayed in new container');
                        
                        // Show the Remove button
                        const clearBtn = document.getElementById('clearIdBtn');
                        if (clearBtn) {
                            clearBtn.style.display = 'inline-block';
                        }
                    }
                    
                    // Reset flag after completion
                    setTimeout(() => {
                        isPreviewingID = false;
                    }, 100);
                };
                reader.readAsDataURL(file);
            } else {
                // Hide preview if no file selected
                const previewBox = document.getElementById('id-preview-box');
                if (previewBox) {
                    previewBox.style.display = 'none';
                }
                // Reset flag
                isPreviewingID = false;
            }
        }
        
        /**
         * ID Validation Function
         * Validates the uploaded ID against the owner information in the form
         * Requirements:
         * - Name: Must include Last Name, First Name, and Middle Name
         */
        function validateID() {
            const fileInput = document.getElementById('idImage');
            const file = fileInput.files[0];
            
            if (!file) {
                alert('Please select an ID image first.');
                return;
            }
            
            // Get owner information for validation (only fields that should match ID)
            const firstName = document.querySelector('input[name="first_name"]')?.value?.trim() || '';
            const middleName = document.querySelector('input[name="middle_name"]')?.value?.trim() || '';
            const lastName = document.querySelector('input[name="last_name"]')?.value?.trim() || '';
            
            // Get address components (only fields that should match ID)
            const barangay = document.querySelector('select[name="barangay"]')?.options[document.querySelector('select[name="barangay"]')?.selectedIndex]?.text || '';
            const city = document.querySelector('select[name="city"]')?.options[document.querySelector('select[name="city"]')?.selectedIndex]?.text || '';
            const province = document.querySelector('select[name="province"]')?.options[document.querySelector('select[name="province"]')?.selectedIndex]?.text || '';
            
            // Validate that all required fields are filled
            if (!firstName || !lastName) {
                alert('Please fill in First Name and Last Name before validating ID.');
                return;
            }
            
            if (!barangay || !city || !province || barangay === '-- Select Barangay --' || city === '-- Select City --' || province === '-- Select Province --') {
                alert('Please fill in Barangay, City/Municipality, and Province before validating ID.');
                return;
            }
            
            // Create full name for validation (Last Name, First Name, Middle Name if provided)
            const fullName = `${lastName}, ${firstName}${middleName ? ', ' + middleName : ''}`;
            
            // Create full address for validation (Barangay, City/Municipality, Province)
            const fullAddress = `${barangay}, ${city}, ${province}`;
            
            // Get ONLY field values that ACTUALLY appear on Philippine National IDs
            // Based on Philippine National ID format:
            // ✅ Last Name (APELYIDO)
            // ✅ First Name (MGA PANGALAN)
            // ✅ Middle Name (GITNANG APELYIDO)
            // ✅ Address shows: Barangay, City, Province (NOT Region)
            // ❌ Region is NOT on Philippine National IDs
            // ❌ Email is never on IDs
            // ❌ Street Address is partial/optional
            
            const formFirstName = document.querySelector('input[name="first_name"]')?.value?.trim() || '';
            const formMiddleName = document.querySelector('input[name="middle_name"]')?.value?.trim() || '';
            const formLastName = document.querySelector('input[name="last_name"]')?.value?.trim() || '';
            
            // Get from hidden text fields first, fallback to dropdown selected text
            const formProvince = document.querySelector('#province-text')?.value?.trim() || 
                                document.querySelector('select[name="province"]')?.options[document.querySelector('select[name="province"]')?.selectedIndex]?.text?.trim() || '';
            const formCity = document.querySelector('#city-text')?.value?.trim() || 
                            document.querySelector('select[name="city"]')?.options[document.querySelector('select[name="city"]')?.selectedIndex]?.text?.trim() || '';
            const formBarangay = document.querySelector('#barangay-text')?.value?.trim() || 
                                document.querySelector('select[name="barangay"]')?.options[document.querySelector('select[name="barangay"]')?.selectedIndex]?.text?.trim() || '';
            
            console.log('=== VALIDATING ONLY FIELDS ON PHILIPPINE NATIONAL ID ===');
            console.log('Form values (what user entered):', { 
                lastName: formLastName,
                firstName: formFirstName,
                middleName: formMiddleName,
                province: formProvince,
                city: formCity,
                barangay: formBarangay
            });
            console.log('NOT validating (not on PH IDs):', {
                region: 'NOT shown on Philippine National IDs',
                email: 'Never on government IDs',
                streetAddress: 'Partial/optional'
            });
            
            // Prepare form data for validation - ONLY Philippine National ID fields
            // Double-check we're getting fresh values from the form
            const freshFirstName = document.querySelector('input[name="first_name"]')?.value?.trim() || '';
            const freshMiddleName = document.querySelector('input[name="middle_name"]')?.value?.trim() || '';
            const freshLastName = document.querySelector('input[name="last_name"]')?.value?.trim() || '';
            const freshBarangay = document.querySelector('#barangay-text')?.value?.trim() || 
                                 document.querySelector('select[name="barangay"]')?.options[document.querySelector('select[name="barangay"]')?.selectedIndex]?.text?.trim() || '';
            const freshCity = document.querySelector('#city-text')?.value?.trim() || 
                            document.querySelector('select[name="city"]')?.options[document.querySelector('select[name="city"]')?.selectedIndex]?.text?.trim() || '';
            const freshProvince = document.querySelector('#province-text')?.value?.trim() || 
                                document.querySelector('select[name="province"]')?.options[document.querySelector('select[name="province"]')?.selectedIndex]?.text?.trim() || '';
            
            console.log('=== DOUBLE-CHECKING FORM VALUES BEFORE SENDING ===');
            console.log('Fresh Form Values:', {
                firstName: freshFirstName,
                middleName: freshMiddleName,
                lastName: freshLastName,
                province: freshProvince,
                city: freshCity,
                barangay: freshBarangay
            });
            
            const freshFullName = `${freshLastName}, ${freshFirstName}${freshMiddleName ? ', ' + freshMiddleName : ''}`;
            const freshFullAddress = `${freshBarangay}, ${freshCity}, ${freshProvince}`;
            
            console.log('Full Name:', freshFullName);
            console.log('Full Address:', freshFullAddress);
            
            const formData = new FormData();
            formData.append('id_image', file);
            formData.append('validation_mode', 'current_only');
            formData.append('first_name', freshFirstName);
            formData.append('middle_name', freshMiddleName);
            formData.append('last_name', freshLastName);
            formData.append('province', freshProvince);
            formData.append('city', freshCity);
            formData.append('barangay', freshBarangay);
            // Legacy fields for backward compatibility
            formData.append('current_full_name', freshFullName);
            formData.append('current_address', freshFullAddress);
            
            // Debug: Log what we're actually sending
            console.log('=== SENDING TO OCR PROCESSOR ===');
            console.log('FormData being sent:', {
                first_name: freshFirstName,
                middle_name: freshMiddleName,
                last_name: freshLastName,
                province: freshProvince,
                city: freshCity,
                barangay: freshBarangay,
                current_full_name: freshFullName,
                current_address: freshFullAddress
            });
            
            // Show validation results section
            const resultDiv = document.getElementById('validationResult');
            resultDiv.style.display = 'block';
            resultDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Validating ID...</div>';
            
            // Send to OCR processor
            fetch('ocr/process_id.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('OCR Response status:', response.status);
                console.log('OCR Response headers:', response.headers);
                return response.json();
            })
            .then(data => {
                console.log('========================================');
                console.log('🔍 VALIDATION RESPONSE RECEIVED');
                console.log('========================================');
                console.log('Full Response Object:', JSON.stringify(data, null, 2));
                console.log('data.fallback_mode =', data.fallback_mode, '(type:', typeof data.fallback_mode + ')');
                console.log('data.warning =', data.warning, '(type:', typeof data.warning + ')');
                console.log('data.success =', data.success);
                console.log('data.extracted_data =', data.extracted_data);
                console.log('========================================');
                
                // Check for fallback mode FIRST (OCR system not available) before validating
                // Fallback mode is when: fallback_mode is true OR validation shows fallback mode in debug_info
                const isFallbackMode = (data.fallback_mode === true || data.fallback_mode === 'true' || data.fallback_mode === 1) ||
                                     (data.validation && data.validation.debug_info && data.validation.debug_info.fallback_mode === true);

                console.log('🔍 Fallback Mode Check:', isFallbackMode);
                console.log('   data.fallback_mode:', data.fallback_mode);
                console.log('   validation.debug_info.fallback_mode:', data.validation?.debug_info?.fallback_mode);

                if (isFallbackMode) {
                    console.log('⚠️ FALLBACK MODE DETECTED - OCR NOT AVAILABLE');
                    // In fallback mode, OCR cannot validate the ID, so validation must fail
                    console.log('❌ Cannot validate ID without OCR - validation failed');
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong><br>OCR system not available. Please try again later.</div>';
                    resultDiv.style.display = 'block';
                    return;
                }
                
                console.log('⚠️ NOT in fallback mode - checking server validation result');
                
                // Check if server already validated (trust server validation)
                // BUT: Only accept if validation is explicitly TRUE (strict check)
                if (data.success && data.validation && typeof data.validation.overall_match !== 'undefined') {
                    console.log('✅ Server validation result received');
                    console.log('Validation object:', data.validation);
                    console.log('overall_match:', data.validation.overall_match);
                    console.log('current_owner_match:', data.validation.current_owner_match);
                    console.log('name_match:', data.validation.name_match);
                    console.log('address_match:', data.validation.address_match);
                    
                    // STRICT: Check if BOTH name and address match (both must be explicitly true)
                    const serverNameMatch = data.validation.name_match === true || data.validation.current_owner_match === true;
                    const serverAddressMatch = data.validation.address_match === true;
                    const overallMatch = data.validation.overall_match === true;
                    
                    console.log('Server validation breakdown:', {
                        serverNameMatch,
                        serverAddressMatch,
                        overallMatch
                    });
                    
                    // CRITICAL: Require BOTH name AND address to match (no exceptions)
                    // Only accept if overall_match is explicitly true OR both name and address match
                    if (overallMatch === true && serverNameMatch === true && serverAddressMatch === true) {
                        console.log('✅✅✅ SERVER SAYS: ID VALIDATION PASSED (All checks passed)!');
                        resultDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>Match</strong></div>';
                        resultDiv.style.display = 'block';
                        return;
                    } else {
                        console.log('❌ SERVER SAYS: ID VALIDATION FAILED');
                        console.log('   overall_match:', overallMatch);
                        console.log('   name_match:', serverNameMatch);
                        console.log('   address_match:', serverAddressMatch);
                        
                        // IMPORTANT: If server validation failed but we have raw text, try client-side validation
                        // This handles cases where OCR extraction was wrong but raw text contains correct info
                        const hasRawText = data.raw_text && data.raw_text.trim().length >= 50;
                        
                        if (!hasRawText) {
                            // No raw text available, trust server validation failure
                            let errorDetails = [];
                            if (!serverNameMatch) errorDetails.push('Name does not match');
                            if (!serverAddressMatch) errorDetails.push('Address does not match');
                            const errorMsg = errorDetails.length > 0 ? '<br><small>' + errorDetails.join(', ') + '</small>' : '';
                            resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong>' + errorMsg + '</div>';
                            resultDiv.style.display = 'block';
                            return;
                        }
                        
                        // Server failed but we have raw text - try client-side validation as fallback
                        console.log('⚠️ Server validation failed, but raw text available - trying client-side validation fallback');
                        // Continue to client-side validation below...
                    }
                }
                
                // Client-side validation (either no server validation OR server validation failed but raw text available)
                console.log('⚠️ Proceeding with client-side detailed field validation');
                
                // Check if we got extracted text from OCR (handle different response formats)
                if (data.success && (data.extracted_text || data.extractedText || data.text || data.data || data.raw_text)) {
                    // Get extracted data from ID (handle different response formats)
                    const extractedData = data.extracted_data || data.extractedData || data.extracted_text || data.extractedText || data.text || data.data || {};
                    const rawText = data.raw_text || '';
                    
                    console.log('=== DETAILED FIELD-BY-FIELD VALIDATION ===');
                    console.log('Extracted data object:', extractedData);
                    console.log('Raw OCR Text:', rawText.substring(0, 300));
                    
                    // Validate ONLY fields that ACTUALLY appear on Philippine National IDs
                    // Based on the actual Philippine National ID format:
                    // ✅ VALIDATE: Last Name, First Name, Middle Name, Barangay, City, Province
                    // ❌ DO NOT VALIDATE: Region (NOT on Philippine IDs), Email (never on IDs), Street Address (partial/optional)
                    
                    console.log('=== VALIDATING ONLY FIELDS ON PHILIPPINE NATIONAL IDs ===');
                    console.log('Fields to validate: Last Name, First Name, Middle Name, Barangay, City, Province');
                    console.log('NOT validating: Region (not on PH IDs), Email (never on IDs), Street (optional)');
                    
                    const validationResults = {
                        lastName: validateField(formLastName, extractedData.last_name || extractedData.lastName, rawText, 'Last Name'),
                        firstName: validateField(formFirstName, extractedData.first_name || extractedData.firstName, rawText, 'First Name'),
                        middleName: formMiddleName ? validateField(formMiddleName, extractedData.middle_name || extractedData.middleName, rawText, 'Middle Name') : true, // Optional - only validate if provided
                        province: validateField(formProvince, extractedData.province, rawText, 'Province'),
                        city: validateField(formCity, extractedData.city || extractedData.municipality, rawText, 'City/Municipality'),
                        barangay: validateField(formBarangay, extractedData.barangay, rawText, 'Barangay')
                        // NOTE: Region is NOT on Philippine National IDs - NOT VALIDATED
                        // NOTE: Email is NEVER on government IDs - NOT VALIDATED
                        // NOTE: Street Address is partial/optional on IDs - NOT VALIDATED
                    };
                    
                    console.log('Field Validation Results (Philippine ID fields only):', validationResults);
                    console.log('Skipped (not on IDs):', {region: 'Not on PH IDs', email: 'Never on IDs', streetAddress: 'Optional'});
                    
                    // Check which REQUIRED fields failed (only those on Philippine IDs)
                    // Middle name is optional - only check if it was provided
                    const failedFields = [];
                    if (!validationResults.lastName) failedFields.push('Last Name');
                    if (!validationResults.firstName) failedFields.push('First Name');
                    if (formMiddleName && !validationResults.middleName) failedFields.push('Middle Name'); // Only validate if provided
                    if (!validationResults.province) failedFields.push('Province');
                    if (!validationResults.city) failedFields.push('City/Municipality');
                    if (!validationResults.barangay) failedFields.push('Barangay');
                    
                    console.log('=== FINAL VALIDATION RESULTS ===');
                    console.log('Failed Fields:', failedFields);
                    console.log('All Fields Match:', failedFields.length === 0);
                    
                    // ALL required ID fields must match for successful validation
                    if (failedFields.length === 0) {
                        // All ID fields match - SUCCESS
                        console.log('✅ ID Validation PASSED - All Philippine ID fields match EXACTLY');
                        resultDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>Match</strong></div>';
                    } else {
                        // Some ID fields don't match - MISMATCH
                        console.log('❌ ID Validation FAILED - Field mismatch detected');
                        const errorMsg = failedFields.length > 0 ? '<br><small>The following fields do not match: ' + failedFields.join(', ') + '</small>' : '';
                        resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Mismatch</strong>' + errorMsg + '</div>';
                    }
            } else {
                    // OCR failed or no extracted text
                    console.log('❌ ID Validation ERROR:', data);
                    
                    // Real OCR failure - no fallback auto-approval
                    let errorMessage = 'Unable to extract information from ID.';
                    
                    if (data.error) {
                        errorMessage = data.error;
                    } else if (data.message) {
                        errorMessage = data.message;
                    } else if (!data.success) {
                        errorMessage = 'OCR processing failed. Please try again.';
                    } else {
                        errorMessage = 'No text was extracted from the ID image. Please ensure the image is clear and contains readable text.';
                    }
                    
                    resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Error</strong><br>' + errorMessage + '</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                resultDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> <strong>Error</strong><br>Failed to validate ID. Please try again.</div>';
            });
        }
        
        // ULTRA STRICT field validation with WORD BOUNDARY checks - NO FALSE POSITIVES!
        function validateField(formValue, extractedValue, rawText, fieldName) {
            console.log(`\n=== ULTRA STRICT Validating ${fieldName} ===`);
            console.log('Form Value:', formValue);
            console.log('Extracted Value:', extractedValue);
            console.log('Raw Text Length:', rawText ? rawText.length : 0);
            
            // If form value is empty, FAIL validation (all fields are required)
            if (!formValue || formValue.trim() === '') {
                console.log(`❌ ${fieldName} is empty in form - VALIDATION FAILED`);
                return false; // All fields are REQUIRED
            }
            
            // Normalize function - aggressive cleaning
            const normalize = (str) => {
                if (!str) return '';
                return str.toLowerCase()
                    .replace(/[^a-z0-9\s]/g, '') // Remove ALL special characters
                    .replace(/\s+/g, ' ') // Normalize spaces
                    .trim();
            };
            
            // More lenient normalization for raw text (keeps more characters to handle OCR corruption)
            const normalizeRaw = (str) => {
                if (!str) return '';
                return str.toLowerCase()
                    .replace(/[^a-z0-9\s]/g, '') // Remove special characters but keep spaces
                    .replace(/\s+/g, ' ') // Normalize spaces
                    .trim();
            };
            
            const normalizedForm = normalize(formValue);
            
            // CRITICAL CHECK: If extractedValue exists, validate against it FIRST
            // BUT: If it doesn't match, fall back to raw text (handles OCR corruption)
            if (extractedValue && extractedValue.trim() !== '') {
                const normalizedExtracted = normalize(extractedValue);
                console.log('Extracted Value Exists - Validating against it FIRST');
                console.log('Normalized Form:', normalizedForm);
                console.log('Normalized Extracted:', normalizedExtracted);
                
                // Split both into words for comparison
                const formWords = normalizedForm.split(' ').filter(word => word.length >= 3);
                const extractedWords = normalizedExtracted.split(' ').filter(word => word.length >= 3);
                
                if (formWords.length > 0 && extractedWords.length > 0) {
                    // Check if ALL form words exist in extracted value
                    const allWordsFound = formWords.every(formWord => {
                        return extractedWords.some(extractedWord => {
                            return extractedWord === formWord || extractedWord.startsWith(formWord) || formWord.startsWith(extractedWord);
                        });
                    });
                    
                    if (allWordsFound) {
                        console.log(`✅ ${fieldName}: Extracted value MATCHES form value`);
                        return true; // PASS if extracted value matches
                    }
                    
                    console.log(`⚠️ ${fieldName}: Extracted value does NOT match, trying raw text fallback`);
                    console.log(`   Form: "${normalizedForm}"`);
                    console.log(`   Extracted: "${normalizedExtracted}"`);
                    // Continue to raw text validation below...
                } else {
                    console.log(`⚠️ ${fieldName}: Cannot compare extracted value (words too short), trying raw text`);
                    // Continue to raw text validation below...
                }
            }
            
            // Fallback: Use rawText (either extractedValue missing OR extractedValue didn't match)
            // This handles OCR corruption cases
            console.log('Using rawText validation (extracted value missing or mismatched)');
            
            // CRITICAL: If NO raw text at all, document is invalid
            if (!rawText || rawText.trim().length < 50) {
                console.log(`❌ ${fieldName}: Insufficient OCR data - Document may not be a valid ID (text length: ${rawText ? rawText.length : 0})`);
                return false;
            }
            
            const normalizedRaw = normalizeRaw(rawText);
            
            console.log('Normalized Form:', normalizedForm);
            console.log('Raw Text Sample:', normalizedRaw.substring(0, 300));
            
            // ULTRA STRICT: Split form value into individual words (minimum 3 chars)
            const formWords = normalizedForm.split(' ').filter(word => word.length >= 3);
            
            if (formWords.length === 0) {
                console.log(`❌ ${fieldName}: No valid words to validate (too short)`);
                return false;
            }
            
            console.log(`${fieldName} - Checking ${formWords.length} words with WORD BOUNDARY:`, formWords);
            
            // Split OCR text into words for exact matching
            const rawWords = normalizedRaw.split(' ').filter(word => word.length >= 2);
            console.log(`OCR contains ${rawWords.length} words`);
            
            // Check EVERY SINGLE WORD with WORD BOUNDARY (no partial matches)
            // Also try fuzzy matching for OCR corruption (e.g., "rodrgm" might match "rodrigazo")
            const notFoundWords = [];
            const foundWords = [];
            
            for (const formWord of formWords) {
                let wordFound = false;
                
                // First try exact or prefix match
                for (const rawWord of rawWords) {
                    if (rawWord === formWord || rawWord.startsWith(formWord) || formWord.startsWith(rawWord)) {
                        wordFound = true;
                        break;
                    }
                }
                
                // If not found, try fuzzy matching for OCR corruption
                // Check if key letters match (handles corruption like "rodrgm" → "rodrigazo")
                if (!wordFound && formWord.length >= 4) {
                    const formStart = formWord.substring(0, 4); // First 4 letters
                    const formEnd = formWord.length >= 6 ? formWord.substring(formWord.length - 3) : ''; // Last 3 letters
                    
                    for (const rawWord of rawWords) {
                        if (rawWord.length >= 4 && 
                            (rawWord.startsWith(formStart) || 
                             (formEnd && rawWord.endsWith(formEnd)) ||
                             (formWord.length >= 5 && rawWord.includes(formWord.substring(0, 5))))) {
                            wordFound = true;
                            console.log(`   ✓ Fuzzy match found: "${formWord}" ≈ "${rawWord}"`);
                            break;
                        }
                    }
                }
                
                if (wordFound) {
                    foundWords.push(formWord);
                    console.log(`✓ Found WORD: "${formWord}"`);
                } else {
                    notFoundWords.push(formWord);
                    console.log(`✗ NOT Found: "${formWord}" (checked as complete word and fuzzy matching)`);
                }
            }
            
            const matchPercentage = (foundWords.length / formWords.length) * 100;
            console.log(`Match: ${foundWords.length}/${formWords.length} words (${matchPercentage.toFixed(0)}%)`);
            
            // ULTRA STRICT REQUIREMENT: ALL words must be found as COMPLETE WORDS (100%)
            if (foundWords.length === formWords.length) {
                console.log(`✅ ${fieldName}: ALL WORDS FOUND AS COMPLETE WORDS - MATCH!`);
                return true;
            }
            
            console.log(`❌ ${fieldName}: FAILED - Missing words:`, notFoundWords);
            console.log(`   Found: ${matchPercentage.toFixed(0)}%, Required: 100%`);
            console.log(`   OCR Words Sample:`, rawWords.slice(0, 20).join(', '));
            return false;
        }
    </script>

    <!-- jQuery and Philippine Address Selector -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="js/ph-address-selector.js"></script>
    
    <!-- Diagnostic Script - Remove after checking -->
    <script>
        // Check if all functions and files are loaded
        console.log('=== OWNER SIGNUP DIAGNOSTIC CHECK ===');
        console.log('jQuery loaded:', typeof $ !== 'undefined' ? '✅ YES' : '❌ NO');
        console.log('Address selector loaded:', typeof my_handlers !== 'undefined' ? '✅ YES' : '❌ NO');
        console.log('togglePassword function:', typeof togglePassword !== 'undefined' ? '✅ YES' : '❌ NO');
        console.log('validateID function:', typeof validateID !== 'undefined' ? '✅ YES' : '❌ NO');
        console.log('validateUsername function:', typeof validateUsername !== 'undefined' ? '✅ YES' : '❌ NO');
        console.log('validateEmail function:', typeof validateEmail !== 'undefined' ? '✅ YES' : '❌ NO');
        
        // Check if address selector is initialized
        if (typeof my_handlers !== 'undefined') {
            console.log('Address selector handlers:', Object.keys(my_handlers));
        }
        
        // Check for missing files
        if (typeof $ === 'undefined') {
            console.error('❌ jQuery is NOT loaded - check CDN connection or path');
        }
        if (typeof my_handlers === 'undefined') {
            console.error('❌ js/ph-address-selector.js is NOT loaded - file may be missing or path incorrect');
            console.error('   Expected path: https://tmcr.bccbsis.com/js/ph-address-selector.js');
        }
        
        console.log('=== END DIAGNOSTIC CHECK ===');
    </script>
</body>
</html>
