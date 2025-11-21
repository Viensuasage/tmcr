<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$errors = [];
$success = "";

// Add user process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($full_name) || empty($username) || empty($email) || empty($role) || empty($password)) {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Check for duplicate username
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $usernameExists = $stmt->fetchColumn();

    if ($usernameExists) {
        $errors[] = "Username already exists.";
    }

    // Check for duplicate email (only if email column exists)
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE email = ?");
        $stmt->execute([$email]);
        $emailExists = $stmt->fetchColumn();

        if ($emailExists) {
            $errors[] = "Email already exists.";
        }
    } catch (PDOException $e) {
        // Email column doesn't exist yet, skip email duplicate check
        // The column will be created when the user is added
    }

    // If no errors, proceed with insert
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Add email column if it doesn't exist
        try {
            $pdo->exec("ALTER TABLE admin ADD COLUMN IF NOT EXISTS email VARCHAR(100)");
        } catch (Exception $e) {
            // Column might already exist
        }
        
        $stmt = $pdo->prepare("INSERT INTO admin (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$full_name, $username, $email, $hashed_password, $role]);
        $success = "User added successfully!";
    }
}

// Set page title for the header
$page_title = "Add New User";
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item"><a href="user_management.php">User Management</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="main-content">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
                <a href="user_management.php" class="btn btn-sm btn-outline-success ml-2">View All Users</a>
            </div>
        <?php endif; ?>

        <!-- Add User Form -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-user-plus"></i> Add New User</h3>
            <div class="card-tools">
              <span class="badge badge-warning">Super Admin Only</span>
            </div>
          </div>
          <div class="card-body">
            <form method="POST" class="mt-3">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" name="full_name" id="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" name="username" id="username" class="form-control" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="role" class="form-label">Role</label>
                            <select name="role" id="role" class="form-control" required>
                                <option value="">-- Select Role --</option>
                                <option value="superadmin" <?= (isset($_POST['role']) && $_POST['role'] === 'superadmin') ? 'selected' : '' ?>>Super Administrator</option>
                                <option value="user" <?= (isset($_POST['role']) && $_POST['role'] === 'user') ? 'selected' : '' ?>>User</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" name="add_user" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Add User
                    </button>
                    <a href="user_management.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to User Management
                    </a>
                </div>
            </form>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-4">
          <div class="col-md-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Quick Actions</h3>
              </div>
              <div class="card-body">
                <a href="user_management.php" class="btn btn-info btn-block mb-2">
                  <i class="fas fa-users"></i> View All Users
                </a>
                <a href="dashboard.php" class="btn btn-success btn-block">
                  <i class="fas fa-tachometer-alt"></i> Back to Dashboard
                </a>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-shield-alt"></i> Role Information</h3>
              </div>
              <div class="card-body">
                <small class="text-muted">
                  <strong>Super Administrator:</strong> Full system access<br>
                  <strong>Administrator:</strong> Full access except user deletion<br>
                  <strong>Owner Manager:</strong> Manage property owners only<br>
                  <strong>Property Manager:</strong> Manage properties only<br>
                  <strong>Classification Viewer:</strong> View classifications only<br>
                  <strong>Assessment Viewer:</strong> View assessments only<br>
                  <strong>User:</strong> Basic dashboard access only
                </small>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
