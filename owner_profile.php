<?php
session_start();
require 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$success_message = '';
$error_message = '';

// Handle profile image upload
if (isset($_POST['upload_image']) && isset($_FILES['profile_image'])) {
    $target_dir = "uploads/profile_images/";
    
    // Create directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file = $_FILES['profile_image'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (in_array($file_extension, $allowed_extensions)) {
        if ($file['size'] <= 5000000) { // 5MB max
            $new_filename = "profile_" . $owner_id . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                // Update database
                $stmt = $pdo->prepare("UPDATE property_owners SET profile_image = ? WHERE id = ?");
                $stmt->execute([$target_file, $owner_id]);
                $success_message = "Profile image uploaded successfully!";
            } else {
                $error_message = "Error uploading file.";
            }
        } else {
            $error_message = "File size must be less than 5MB.";
        }
    } else {
        $error_message = "Only JPG, JPEG, PNG & GIF files are allowed.";
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $contact_number = trim($_POST['contact_number']);
    $address = trim($_POST['address']);
    
    // Validate required fields
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error_message = "First name, last name, and email are required.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE property_owners SET 
                first_name = ?, 
                middle_name = ?, 
                last_name = ?, 
                email = ?, 
                contact_number = ?, 
                address = ?,
                updated_at = NOW()
                WHERE id = ?");
            
            $stmt->execute([
                $first_name,
                $middle_name,
                $last_name,
                $email,
                $contact_number,
                $address,
                $owner_id
            ]);
            
            // Update session name
            $_SESSION['owner_name'] = $first_name . ' ' . $last_name;
            
            $success_message = "Profile updated successfully!";
        } catch (PDOException $e) {
            $error_message = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "New passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM property_owners WHERE id = ?");
        $stmt->execute([$owner_id]);
        $owner = $stmt->fetch();
        
        if (password_verify($current_password, $owner['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE property_owners SET password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$hashed_password, $owner_id]);
            $success_message = "Password changed successfully!";
        } else {
            $error_message = "Current password is incorrect.";
        }
    }
}

// Get owner information
$stmt = $pdo->prepare("SELECT * FROM property_owners WHERE id = ?");
$stmt->execute([$owner_id]);
$owner = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - TMCR & GIS</title>
    
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- AdminLTE 3.2.0 -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    
    <!-- Custom Owner Portal Styles -->
    <?php include 'includes/owner_styles.php'; ?>
    
    <style>
        .profile-image-container {
            position: relative;
            width: 200px;
            height: 200px;
            margin: 0 auto 20px;
        }
        
        .profile-image {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #007bff;
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .profile-image-overlay {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #007bff;
            color: white;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
        
        .profile-image-overlay:hover {
            background: #0056b3;
            transform: scale(1.1);
        }
        
        .profile-card {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px 10px 0 0;
        }
        
        .info-box-custom {
            border-left: 3px solid #007bff;
        }
        
        .card-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;
            color: white !important;
            border-bottom: none !important;
        }
        
        .card-header h3 {
            color: white !important;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;
            border: none !important;
            color: white !important;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #0056b3 0%, #004085 100%) !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <?php include 'includes/owner_header.php'; ?>

    <?php include 'includes/owner_sidebar.php'; ?>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1><i class="fas fa-user-circle"></i> My Profile</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="owner_dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active">My Profile</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Success/Error Messages -->
                <?php if ($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Profile Card -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="profile-card">
                                <div class="profile-image-container">
                                    <img src="<?php echo !empty($owner['profile_image']) ? htmlspecialchars($owner['profile_image']) : 'dist/img/default-avatar.svg'; ?>" 
                                         alt="Profile Image" 
                                         class="profile-image" 
                                         id="profileImagePreview">
                                    <label for="profileImageInput" class="profile-image-overlay">
                                        <i class="fas fa-camera"></i>
                                    </label>
                                </div>
                                <h3><?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name']); ?></h3>
                                <p class="mb-0"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($owner['email']); ?></p>
                                <p class="mb-0"><small>Member since: <?php echo date('F Y', strtotime($owner['created_at'])); ?></small></p>
                            </div>
                            
                            <div class="card-body">
                                <form method="POST" enctype="multipart/form-data" id="imageUploadForm" style="display: none;">
                                    <input type="file" name="profile_image" id="profileImageInput" accept="image/*" onchange="uploadImage()">
                                    <button type="submit" name="upload_image" id="uploadButton"></button>
                                </form>
                                
                                <div class="info-box info-box-custom">
                                    <span class="info-box-icon bg-info"><i class="fas fa-id-card"></i></span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Account Status</span>
                                        <span class="info-box-number">
                                            <span class="badge badge-success">Active</span>
                                        </span>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                    </div>

                    <!-- Profile Information Form -->
                    <div class="col-md-8">
                        <!-- Personal Information -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title"><i class="fas fa-user-edit"></i> Personal Information</h3>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="first_name">First Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="first_name" name="first_name" 
                                                       value="<?php echo htmlspecialchars($owner['first_name']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="middle_name">Middle Name</label>
                                                <input type="text" class="form-control" id="middle_name" name="middle_name" 
                                                       value="<?php echo htmlspecialchars($owner['middle_name']); ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label for="last_name">Last Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" id="last_name" name="last_name" 
                                                       value="<?php echo htmlspecialchars($owner['last_name']); ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="email">Email Address <span class="text-danger">*</span></label>
                                                <input type="email" class="form-control" id="email" name="email" 
                                                       value="<?php echo htmlspecialchars($owner['email']); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="contact_number">Contact Number</label>
                                                <input type="text" class="form-control" id="contact_number" name="contact_number" 
                                                       value="<?php echo htmlspecialchars($owner['contact_number']); ?>" 
                                                       placeholder="+63 XXX XXX XXXX">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="address">Address</label>
                                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($owner['address']); ?></textarea>
                                    </div>
                                    
                                    
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </section>
    </div>

    <?php include 'includes/owner_footer.php'; ?>
</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>

<script>
// Preview image before upload
$('#profileImageInput').on('change', function(e) {
    var file = e.target.files[0];
    if (file) {
        var reader = new FileReader();
        reader.onload = function(e) {
            $('#profileImagePreview').attr('src', e.target.result);
        }
        reader.readAsDataURL(file);
    }
});

// Auto-submit form when image is selected
function uploadImage() {
    if (confirm('Do you want to upload this image?')) {
        $('#uploadButton').click();
    } else {
        $('#profileImageInput').val('');
    }
}

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    $('.alert').fadeOut('slow');
}, 5000);
</script>

</body>
</html>
