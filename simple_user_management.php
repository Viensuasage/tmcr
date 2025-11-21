<?php
session_start();
require 'db_connect.php';
require 'includes/role_access.php';

// Only superadmin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$errors = [];
$success = "";

// Add user process
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $full_name = trim($_POST['full_name']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($full_name) || empty($role) || empty($password)) {
        $errors[] = "All fields are required.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Generate username from full name
    $username = strtolower(str_replace(' ', '', $full_name)) . rand(100, 999);

    // Check for duplicate username
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $usernameExists = $stmt->fetchColumn();

    if ($usernameExists) {
        // If username exists, generate a different one
        $username = strtolower(str_replace(' ', '', $full_name)) . rand(1000, 9999);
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
        $stmt->execute([$full_name, $username, '', $hashed_password, $role]);
        $success = "User added successfully! Username: " . $username;
    }
}

// Delete user process
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Prevent deleting self
    if ($user_id == $_SESSION['user_id']) {
        $errors[] = "You cannot delete your own account.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM admin WHERE id = ?");
        $stmt->execute([$user_id]);
        $success = "User deleted successfully.";
    }
}

// Get all users for display
$stmt = $pdo->prepare("SELECT * FROM admin ORDER BY id DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// Get user count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM admin");
$stmt->execute();
$userCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Set page title for the header
$page_title = "User Management";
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
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      
      <!-- Success/Error Messages -->
      <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
          <h5><i class="icon fas fa-check"></i> Success!</h5>
          <?php echo htmlspecialchars($success); ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
          <h5><i class="icon fas fa-ban"></i> Error!</h5>
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="row">
        <!-- Add User Form -->
        <div class="col-md-4">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-user-plus"></i> Add New User
                <span class="badge badge-danger float-right">Super Admin Only</span>
              </h3>
            </div>
            <div class="card-body">
              <form method="POST" action="">
                <div class="form-group">
                  <label for="full_name">Full Name</label>
                  <input type="text" class="form-control" id="full_name" name="full_name" 
                         value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>" 
                         placeholder="Enter full name" required>
                </div>
                
                <div class="form-group">
                  <label for="role">Role</label>
                  <select class="form-control" id="role" name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="superadmin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'superadmin') ? 'selected' : ''; ?>>Super Administrator</option>
                    <option value="user" <?php echo (isset($_POST['role']) && $_POST['role'] === 'user') ? 'selected' : ''; ?>>User</option>
                  </select>
                </div>
                
                <div class="form-group">
                  <label for="password">Password</label>
                  <input type="password" class="form-control" id="password" name="password" 
                         placeholder="Enter password (min 6 characters)" required>
                </div>
                
                <div class="form-group">
                  <label for="confirm_password">Confirm Password</label>
                  <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                         placeholder="Confirm password" required>
                </div>
                
                <button type="submit" name="add_user" class="btn btn-primary btn-block">
                  <i class="fas fa-plus"></i> Add User
                </button>
              </form>
              
              <div class="mt-3">
                <small class="text-muted">
                  <i class="fas fa-info-circle"></i> 
                  Username will be auto-generated from the full name.
                </small>
              </div>
            </div>
          </div>
        </div>

        <!-- User List -->
        <div class="col-md-8">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-users"></i> Active Users
                <span class="badge badge-info float-right"><?php echo $userCount; ?> Users</span>
              </h3>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th>ID</th>
                      <th>Full Name</th>
                      <th>Username</th>
                      <th>Role</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($users)): ?>
                      <tr>
                        <td colspan="5" class="text-center text-muted">No users found</td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($users as $user): ?>
                        <tr>
                          <td><?php echo htmlspecialchars($user['id']); ?></td>
                          <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                          <td><code><?php echo htmlspecialchars($user['username']); ?></code></td>
                          <td>
                            <span class="badge badge-<?php echo $user['role'] === 'superadmin' ? 'danger' : ($user['role'] === 'admin' ? 'danger' : 'info'); ?>">
                              <?php echo $user['role'] === 'admin' ? 'Super Administrator' : getRoleDisplayName($user['role']); ?>
                            </span>
                          </td>
                          <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                              <a href="?delete=<?php echo $user['id']; ?>" 
                                 class="btn btn-danger btn-sm"
                                 onclick="return confirm('Are you sure you want to delete this user?')">
                                <i class="fas fa-trash"></i> Delete
                              </a>
                            <?php else: ?>
                              <span class="text-muted">Current User</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
