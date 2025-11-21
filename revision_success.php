<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['owner_id'])) {
    header('Location: owner_login.php');
    exit();
}

// Get owner information
require_once 'db_connect.php';
$owner_id = $_SESSION['owner_id'];
$owner_query = "SELECT * FROM property_owners WHERE id = ?";
$owner_stmt = $pdo->prepare($owner_query);
$owner_stmt->execute([$owner_id]);
$owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);

// Get success message from session
$success_message = $_SESSION['revision_success'] ?? '';
$revision_id = $_SESSION['revision_id'] ?? '';

// Clear the session variables
unset($_SESSION['revision_success']);
unset($_SESSION['revision_id']);

// If no success message, redirect to dashboard
if (empty($success_message)) {
    header('Location: owner_dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revision Submitted Successfully - TMCR & GIS System</title>
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        body {
            font-family: 'Source Sans Pro', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .success-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 60px 40px;
            text-align: center;
            max-width: 500px;
            width: 90%;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: #28a745;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 40px;
            color: white;
        }

        .success-title {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .success-message {
            font-size: 18px;
            color: #7f8c8d;
            margin-bottom: 40px;
            line-height: 1.6;
        }

        .dashboard-btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .dashboard-btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,123,255,0.3);
        }

        .revision-id {
            background: #e9ecef;
            color: #495057;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            margin-top: 20px;
            display: inline-block;
        }

        .auto-redirect {
            font-size: 14px;
            color: #6c757d;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>

        <h1 class="success-title">THANK YOU</h1>

        <p class="success-message">
            <?php echo htmlspecialchars($success_message); ?>
        </p>

        <?php if (!empty($revision_id)): ?>
            <div class="revision-id">
                <i class="fas fa-tag"></i> Revision ID: <?php echo htmlspecialchars($revision_id); ?>
            </div>
        <?php endif; ?>

        <div style="margin-top: 40px;">
            <a href="owner_dashboard.php" class="dashboard-btn">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
        </div>

        <div class="auto-redirect">
            <i class="fas fa-clock"></i> Redirecting to dashboard in <span id="countdown">5</span> seconds...
        </div>
    </div>

    <script>
        // Auto-redirect countdown
        let countdown = 5;
        const countdownElement = document.getElementById('countdown');

        function updateCountdown() {
            countdown--;
            countdownElement.textContent = countdown;

            if (countdown <= 0) {
                window.location.href = 'owner_dashboard.php';
            }
        }

        // Update countdown every second
        setInterval(updateCountdown, 1000);
    </script>
</body>
</html>
