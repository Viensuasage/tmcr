<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and is a computer operator
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'computer_operator') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submission for profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Validate required fields
    if (empty($full_name) || empty($email)) {
        $error = "Full Name and Email are required fields.";
    } else {
        try {
            // Handle photo upload
            $photo_path = null;
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                
                if (!in_array($_FILES['photo']['type'], $allowed_types)) {
                    $error = "Invalid file type. Only JPG, PNG, and GIF are allowed.";
                } else {
                    // Create uploads directory if it doesn't exist
                    $upload_dir = 'uploads/profiles/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Generate unique filename
                    $file_extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $filepath)) {
                        $photo_path = $filepath;
                    } else {
                        $error = "Failed to upload photo.";
                    }
                }
            }
            
            if (empty($error)) {
                // Update user profile
                if ($photo_path) {
                    // Update with photo
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, photo = ? WHERE id = ?");
                    $stmt->execute([$full_name, $email, $phone, $address, $photo_path, $user_id]);
                } else {
                    // Update without photo
                    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
                    $stmt->execute([$full_name, $email, $phone, $address, $user_id]);
                }
                
                // Update session data
                $_SESSION['full_name'] = $full_name;
                if ($photo_path) {
                    $_SESSION['photo'] = $photo_path;
                }
                
                $message = "Profile updated successfully!";
            }
        } catch (Exception $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Get current user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching user data: " . $e->getMessage();
}
?>

<?php include 'includes/header.php'; ?>

<style>
.profile-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 20px 0;
}

.profile-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin: 0 auto;
    max-width: 800px;
}

.profile-header {
    background: linear-gradient(135deg, #87CEEB 0%, #5F9EA0 100%);
    color: white;
    padding: 30px;
    text-align: center;
    position: relative;
}

.profile-header h1 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.profile-header p {
    font-size: 1rem;
    margin: 8px 0 0 0;
    opacity: 0.9;
}

.profile-body {
    padding: 30px;
}

.profile-photo-section {
    text-align: center;
    margin-bottom: 30px;
    padding-bottom: 30px;
    border-bottom: 2px solid #e9ecef;
}

.profile-photo {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid #87CEEB;
    box-shadow: 0 10px 30px rgba(135, 206, 235, 0.3);
    margin-bottom: 20px;
}

.photo-upload-btn {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    margin-top: 10px;
}

.photo-upload-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(23, 162, 184, 0.3);
}

.form-section {
    margin-bottom: 25px;
}

.section-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 50px;
    height: 2px;
    background: linear-gradient(135deg, #87CEEB 0%, #5F9EA0 100%);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-label.required::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #f8f9fa;
    min-height: 45px;
    line-height: 1.5;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #87CEEB;
    background: white;
    box-shadow: 0 0 0 3px rgba(135, 206, 235, 0.1);
    transform: translateY(-2px);
}

.input-group {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #87CEEB;
    font-size: 1.1rem;
    z-index: 2;
}

.input-group .form-control {
    padding-left: 45px;
}

.form-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin-top: 5px;
}

.profile-footer {
    background: #f8f9fa;
    padding: 20px 30px;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn {
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #87CEEB 0%, #5F9EA0 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(135, 206, 235, 0.3);
    color: white;
    text-decoration: none;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.alert {
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 10px;
    border: none;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.user-info-section {
    background: #f8f9fa;
    border-radius: 15px;
    padding: 20px;
    margin-bottom: 30px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #dee2e6;
}

.info-row:last-child {
    border-bottom: none;
}

.info-label {
    font-weight: 600;
    color: #495057;
}

.info-value {
    color: #6c757d;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .profile-body {
        padding: 20px;
    }
    
    .profile-header {
        padding: 20px;
    }
    
    .profile-header h1 {
        font-size: 1.8rem;
    }
    
    .profile-footer {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    .info-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1>My Profile</h1>
        </div>
                 <div class="col-sm-6">
           <ol class="breadcrumb float-sm-right">
             <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
             <li class="breadcrumb-item active">Profile</li>
           </ol>
         </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="profile-container">
        <div class="profile-card">
          <div class="profile-header">
            <h1><i class="fas fa-user-circle"></i> Computer Operator Profile</h1>
            <p>Manage your personal information and profile photo</p>
          </div>
          
          <div class="profile-body">
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="profileForm">
              <!-- Profile Photo Section -->
              <div class="profile-photo-section">
                <h3 class="section-title"><i class="fas fa-camera"></i> Profile Photo</h3>
                
                <div class="profile-photo-container">
                  <?php if (!empty($user['photo']) && file_exists($user['photo'])): ?>
                      <img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Profile Photo" class="profile-photo" id="profilePhoto">
                  <?php else: ?>
                      <img src="dist/img/default.jpg" alt="Default Profile Photo" class="profile-photo" id="profilePhoto">
                  <?php endif; ?>
                  
                  <div>
                    <label for="photo" class="photo-upload-btn">
                      <i class="fas fa-upload"></i> Upload New Photo
                    </label>
                    <input type="file" id="photo" name="photo" accept="image/*" style="display: none;" onchange="previewPhoto(this)">
                  </div>
                                     <div class="form-text">Supported formats: JPG, PNG, GIF</div>
                </div>
              </div>

              <!-- Personal Information Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-user"></i> Personal Information</h3>
                
                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label required">Full Name</label>
                    <div class="input-group">
                      <i class="fas fa-user input-icon"></i>
                      <input type="text" name="full_name" class="form-control" required 
                             value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" 
                             placeholder="Enter your full name">
                    </div>
                    <div class="invalid-feedback">Please enter your full name</div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label required">Email Address</label>
                    <div class="input-group">
                      <i class="fas fa-envelope input-icon"></i>
                      <input type="email" name="email" class="form-control" required 
                             value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                             placeholder="Enter your email address">
                    </div>
                    <div class="invalid-feedback">Please enter a valid email address</div>
                  </div>
                </div>
                
                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <div class="input-group">
                      <i class="fas fa-phone input-icon"></i>
                      <input type="tel" name="phone" class="form-control" 
                             value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                             placeholder="Enter your phone number">
                    </div>
                    <div class="form-text">Optional field</div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Address</label>
                    <div class="input-group">
                      <i class="fas fa-map-marker-alt input-icon"></i>
                      <input type="text" name="address" class="form-control" 
                             value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" 
                             placeholder="Enter your address">
                    </div>
                    <div class="form-text">Optional field</div>
                  </div>
                </div>
              </div>

              <!-- Account Information Section -->
              <div class="form-section">
                <h3 class="section-title"><i class="fas fa-info-circle"></i> Account Information</h3>
                
                <div class="user-info-section">
                  <div class="info-row">
                    <span class="info-label">Username:</span>
                    <span class="info-value"><?php echo htmlspecialchars($user['username'] ?? ''); ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Role:</span>
                    <span class="info-value">
                      <span class="badge badge-success">Computer Operator</span>
                    </span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Account Created:</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($user['created_at'] ?? 'now')); ?></span>
                  </div>
                  <div class="info-row">
                    <span class="info-label">Last Updated:</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($user['updated_at'] ?? 'now')); ?></span>
                  </div>
                </div>
              </div>

                             <div class="profile-footer">
                 <a href="dashboard.php" class="btn btn-secondary">
                   <i class="fas fa-arrow-left"></i> Back to Dashboard
                 </a>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save"></i> Update Profile
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<script>
// Preview photo before upload
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const profilePhoto = document.getElementById('profilePhoto');
            profilePhoto.src = e.target.result;
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Form validation
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('profileForm');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
                field.classList.add('is-valid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }
    });
    
    // Real-time validation
    form.querySelectorAll('input').forEach(input => {
        input.addEventListener('input', function() {
            if (this.hasAttribute('required') && this.value.trim()) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else if (this.hasAttribute('required') && !this.value.trim()) {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>
