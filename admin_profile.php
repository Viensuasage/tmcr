<?php
session_start();
require 'db_connect.php';

if (!function_exists('ensureTableColumns')) {
    function ensureTableColumns(PDO $pdo, string $table, array $columns)
    {
        foreach ($columns as $column => $definition) {
            try {
                $stmt = $pdo->prepare("SHOW COLUMNS FROM {$table} LIKE ?");
                $stmt->execute([$column]);

                if ($stmt->rowCount() === 0) {
                    $pdo->exec("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
                }
            } catch (PDOException $e) {
                error_log(strtoupper($table) . " column check failed for {$column}: " . $e->getMessage());
            }
        }
    }
}

if (!function_exists('ensureAdminProfileColumns')) {
    function ensureAdminProfileColumns(PDO $pdo)
    {
        $adminColumns = [
            'first_name' => 'VARCHAR(100) DEFAULT NULL',
            'last_name' => 'VARCHAR(100) DEFAULT NULL',
            'full_name' => 'VARCHAR(255) DEFAULT NULL',
            'email' => 'VARCHAR(255) DEFAULT NULL',
            'photo' => 'VARCHAR(500) DEFAULT NULL',
            'created_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ];

        $userColumns = [
            'first_name' => 'VARCHAR(100) DEFAULT NULL',
            'last_name' => 'VARCHAR(100) DEFAULT NULL',
            'photo' => 'VARCHAR(500) DEFAULT NULL'
        ];

        ensureTableColumns($pdo, 'admin', $adminColumns);
        ensureTableColumns($pdo, 'users', $userColumns);
    }
}

// Ensure the current user is an authenticated admin or superadmin
$session_role = $_SESSION['user_role'] ?? $_SESSION['role'] ?? null;

if (!isset($_SESSION['user_id']) || !in_array($session_role, ['admin', 'superadmin'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Ensure admin table has required profile columns before any operations
if ($pdo instanceof PDO) {
    ensureAdminProfileColumns($pdo);
}

// Handle form submission for profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($first_name . ' ' . $last_name);

    // Validate required fields
    if (empty($first_name) || empty($email)) {
        $error = "First name and Gmail address are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || stripos($email, '@gmail.com') !== strlen($email) - 10) {
        $error = "Please enter a valid Gmail address.";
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
                // Determine if an admin profile record already exists
                $adminProfileExists = false;
                $existsStmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE id = ?");
                $existsStmt->execute([$user_id]);
                $adminProfileExists = $existsStmt->fetchColumn() > 0;

                if ($adminProfileExists) {
                    // Update existing admin profile
                    if ($photo_path) {
                        $stmt = $pdo->prepare("UPDATE admin SET first_name = ?, last_name = ?, full_name = ?, email = ?, photo = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$first_name, $last_name, $full_name, $email, $photo_path, $user_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE admin SET first_name = ?, last_name = ?, full_name = ?, email = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$first_name, $last_name, $full_name, $email, $user_id]);
                    }
                } else {
                    // Create a new admin profile record if missing (e.g., legacy migration)
                    $insertColumns = ['first_name', 'last_name', 'full_name', 'email', 'role'];
                    $placeholders = ['?', '?', '?', '?', '?'];
                    $values = [$first_name, $last_name, $full_name, $email, 'admin'];

                    // Attempt to reuse legacy credentials when available
                    $legacyStmt = $pdo->prepare("SELECT username, password, photo FROM users WHERE id = ? LIMIT 1");
                    $legacyStmt->execute([$user_id]);
                    $legacyData = $legacyStmt->fetch(PDO::FETCH_ASSOC);

                    if ($legacyData && !empty($legacyData['username'])) {
                        $insertColumns[] = 'username';
                        $placeholders[] = '?';
                        $values[] = $legacyData['username'];
                    }

                    if ($legacyData && !empty($legacyData['password'])) {
                        $insertColumns[] = 'password';
                        $placeholders[] = '?';
                        $values[] = $legacyData['password'];
                    }

                    if ($photo_path) {
                        $insertColumns[] = 'photo';
                        $placeholders[] = '?';
                        $values[] = $photo_path;
                    } elseif ($legacyData && !empty($legacyData['photo'])) {
                        $insertColumns[] = 'photo';
                        $placeholders[] = '?';
                        $values[] = $legacyData['photo'];
                    }

                    $insertSql = sprintf(
                        'INSERT INTO admin (%s, created_at, updated_at) VALUES (%s, NOW(), NOW())',
                        implode(', ', $insertColumns),
                        implode(', ', $placeholders)
                    );
                    $insertStmt = $pdo->prepare($insertSql);
                    $insertStmt->execute($values);
                }

                // Keep legacy users table (if present) in sync for compatibility
                try {
                    if ($photo_path) {
                        $userStmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, full_name = ?, email = ?, photo = ?, updated_at = NOW() WHERE id = ?");
                        $userStmt->execute([$first_name, $last_name, $full_name, $email, $photo_path, $user_id]);
                    } else {
                        $userStmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, full_name = ?, email = ?, updated_at = NOW() WHERE id = ?");
                        $userStmt->execute([$first_name, $last_name, $full_name, $email, $user_id]);
                    }
                } catch (Exception $syncException) {
                    error_log('Admin profile sync to users table failed: ' . $syncException->getMessage());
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
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Fallback attempt to fetch from legacy users table
        $legacyStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $legacyStmt->execute([$user_id]);
        $legacyUser = $legacyStmt->fetch(PDO::FETCH_ASSOC);

        if ($legacyUser) {
            $legacyFirst = $legacyUser['first_name'] ?? null;
            $legacyLast = $legacyUser['last_name'] ?? null;
            $legacyFull = $legacyUser['full_name'] ?? trim(($legacyFirst ?? '') . ' ' . ($legacyLast ?? ''));

            $user = [
                'id' => $legacyUser['id'],
                'first_name' => $legacyFirst,
                'last_name' => $legacyLast,
                'full_name' => $legacyFull,
                'email' => $legacyUser['email'] ?? null,
                'photo' => $legacyUser['photo'] ?? null,
                'username' => $legacyUser['username'] ?? null,
                'role' => 'admin',
                'created_at' => $legacyUser['created_at'] ?? null,
                'updated_at' => $legacyUser['updated_at'] ?? null
            ];
        } else {
            $error = "Unable to load your profile information. Please contact a system administrator.";
        }
    }
} catch (Exception $e) {
    $error = "Error fetching user data: " . $e->getMessage();
}
?>

<?php
$page_title = $page_title ?? 'Admin Profile';
include 'includes/header.php';
?>

<style>
/* Enhanced design with blue gradient styling */
.profile-container {
    background:   #6495ED;
    min-height: 100vh;
    padding: 40px 0;
    position: relative;
}

.profile-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
    opacity: 0.3;
    pointer-events: none;
}

.profile-card {
    max-width: 800px;
    margin: 0 auto;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(255, 255, 255, 0.2);
    padding: 30px 40px;
    position: relative;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.profile-header {
    margin-bottom: 25px;
    text-align: center;
    position: relative;
}

.profile-header::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 3px;
    background:  #6495ED;
    border-radius: 2px;
}

.profile-header h1 {
    font-size: 1.4rem;
    font-weight: 700;
    background:   #6495ED;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin: 0;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.profile-body {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.profile-photo-section {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 20px 0;
    background: linear-gradient(135deg, rgba(79, 172, 254, 0.1), rgba(0, 242, 254, 0.1));
    border-radius: 15px;
    margin-bottom: 20px;
    position: relative;
    overflow: hidden;
}

.profile-photo-section::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(79, 172, 254, 0.1) 0%, transparent 70%);
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-10px) rotate(180deg); }
}

.profile-photo {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid rgba(79, 172, 254, 0.3);
    margin-bottom: 20px;
    box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative;
    z-index: 2;
}

.profile-photo:hover {
    transform: scale(1.05);
    box-shadow: 0 15px 40px rgba(79, 172, 254, 0.4);
}

.photo-buttons {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: center;
}

.photo-upload-btn {
    background:   #6495ED;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s ease;
    min-width: 140px;
    box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
    position: relative;
    overflow: hidden;
}

.photo-upload-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.photo-upload-btn:hover::before {
    left: 100%;
}

.photo-upload-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
}

.photo-delete-btn {
    background: rgba(255, 255, 255, 0.9);
    color: #4facfe;
    border: 2px solid rgba(79, 172, 254, 0.3);
    padding: 12px 24px;
    border-radius: 25px;
    font-weight: 600;
    font-size: 0.9rem;
    cursor: pointer;
    transition: all 0.3s ease;
    min-width: 140px;
    backdrop-filter: blur(10px);
}

.photo-delete-btn:hover {
    background: rgba(79, 172, 254, 0.1);
    border-color: #4facfe;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.2);
}

.form-section {
    background: rgba(255, 255, 255, 0.8);
    border-radius: 15px;
    padding: 25px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    position: relative;
    overflow: hidden;
}

.form-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background:   #6495ED;
}

.section-title {
    font-size: 1rem;
    font-weight: 700;
    background:   #6495ED;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 20px;
    letter-spacing: 0.3px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 12px;
}

.form-row .form-group {
    flex: 1;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-label {
    font-size: 0.9rem;
    font-weight: 600;
    color: #4a5568;
    margin-bottom: 6px;
}

.form-label.required::after {
    content: ' *';
    color: #e53e3e;
}

.form-control {
    border: 2px solid rgba(79, 172, 254, 0.2);
    border-radius: 12px;
    padding: 12px 16px;
    font-size: 0.9rem;
    background: rgba(255, 255, 255, 0.9);
    transition: all 0.3s ease;
    color: #2d3748;
    backdrop-filter: blur(10px);
    position: relative;
}

.form-control:focus {
    outline: none;
    border-color: #4facfe;
    box-shadow: 0 0 0 4px rgba(79, 172, 254, 0.1);
    background: rgba(255, 255, 255, 1);
    transform: translateY(-2px);
}

.form-control::placeholder {
    color: rgba(79, 172, 254, 0.6);
    font-weight: 500;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.profile-footer {
    margin-top: 15px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.profile-footer .btn-secondary {
    background: rgba(255, 255, 255, 0.9);
    color: #4facfe;
    border: 2px solid rgba(79, 172, 254, 0.3);
    border-radius: 25px;
    padding: 12px 24px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    backdrop-filter: blur(10px);
}

.profile-footer .btn-secondary:hover {
    background: rgba(79, 172, 254, 0.1);
    border-color: #4facfe;
    color: #4facfe;
    text-decoration: none;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.2);
}

.profile-footer .btn-primary {
    background:   #6495ED;
    color: white;
    border: none;
    border-radius: 25px;
    padding: 12px 32px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
    position: relative;
    overflow: hidden;
}

.profile-footer .btn-primary::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
    transition: left 0.5s;
}

.profile-footer .btn-primary:hover::before {
    left: 100%;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(79, 172, 254, 0.4);
}

.alert {
    border-radius: 12px;
    padding: 16px 20px;
    border: none;
    font-weight: 600;
}

.alert-success {
    background: rgba(72, 187, 120, 0.15);
    color: #276749;
}

.alert-danger {
    background: rgba(229, 62, 62, 0.15);
    color: #822727;
}

@media (max-width: 992px) {
    .profile-card {
        padding: 30px;
    }
    .profile-body {
        flex-direction: column;
    }
    .profile-photo-section {
        margin-bottom: 20px;
        flex: none;
        max-width: none;
    }
}

@media (max-width: 576px) {
    .profile-card {
        padding: 24px;
    }
    .form-row {
        flex-direction: column;
    }
    .profile-footer {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    .profile-footer .btn-primary,
    .profile-footer .btn-secondary {
        width: 100%;
        text-align: center;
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
            <h1>Public profile</h1>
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
                <?php if (!empty($user['photo']) && file_exists($user['photo'])): ?>
                    <img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Profile Photo" class="profile-photo" id="profilePhoto">
                <?php else: ?>
                    <img src="dist/img/default.jpg" alt="Default Profile Photo" class="profile-photo" id="profilePhoto">
                <?php endif; ?>
                
                <div class="photo-buttons">
                  <label for="photo" class="photo-upload-btn">
                    Change picture
                  </label>
                  <input type="file" id="photo" name="photo" accept="image/*" style="display: none;" onchange="previewPhoto(this)">
                  
                  <button type="button" class="photo-delete-btn" onclick="deletePhoto()">
                    Delete picture
                  </button>
                </div>
              </div>

              <!-- Form Section -->
              <div class="form-section">
                <div class="form-row">
                  <div class="form-group">
                    <label class="form-label">First name</label>
                    <input type="text" name="first_name" class="form-control" 
                           value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" 
                           placeholder="Enter first name">
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Last name</label>
                    <input type="text" name="last_name" class="form-control" 
                           value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" 
                           placeholder="Enter last name">
                  </div>
                </div>
                
                <div class="form-row">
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
                  
                  <div class="form-group">
                    <label class="form-label required">Gmail Address</label>
                    <input type="email" name="email" class="form-control" required 
                           value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" 
                           placeholder="example@gmail.com">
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
                      <span class="badge badge-primary">Administrator</span>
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
                  Back to Dashboard
                </a>
                <button type="submit" class="btn btn-primary">
                  Update Profile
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

function deletePhoto() {
    if (confirm('Are you sure you want to delete your profile photo?')) {
        // Set a hidden input to indicate photo deletion
        const deleteInput = document.createElement('input');
        deleteInput.type = 'hidden';
        deleteInput.name = 'delete_photo';
        deleteInput.value = '1';
        document.getElementById('profileForm').appendChild(deleteInput);
        
        // Reset the photo to default
        document.getElementById('profilePhoto').src = 'dist/img/default.jpg';
        
        // Clear the file input
        document.getElementById('photo').value = '';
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

