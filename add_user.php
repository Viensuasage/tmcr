<?php
session_start();
require 'db_connect.php';

// Only superadmin can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = $_POST['role']; // 'superadmin', 'admin', etc.
    $password = $_POST['password'];

    // Basic validation
    if (empty($full_name) || empty($username) || empty($role) || empty($password)) {
        $message = "<div class='alert alert-danger'>All fields are required.</div>";
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $message = "<div class='alert alert-warning'>Username already exists. Choose another.</div>";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO users (full_name, username, role, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$full_name, $username, $role, $hashed_password]);

            $message = "<div class='alert alert-success'>✅ User added successfully!</div>";
        }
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
        <?php echo $message; ?>
        
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">User Information</h3>
          </div>
          <div class="card-body">
            <form method="POST" class="mt-3">
                <div class="form-group">
                    <label for="full_name" class="form-label">Full Name</label>
                    <input type="text" name="full_name" id="full_name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" id="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-control" required>
                        <option value="">-- Select Role --</option>
                        <option value="superadmin">Super Admin</option>
                        <option value="admin">Admin</option>
                       
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <input type="text" name="password" id="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Add User</button>
                    <a href="user_management.php" class="btn btn-secondary">Back to User Management</a>
                </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
