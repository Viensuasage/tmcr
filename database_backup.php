<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Allow only superadmin to access database backup
if (!isSuperAdmin()) {
    header("Location: dashboard.php?error=access_denied");
    exit;
}

$errors = [];
$success = "";

// Handle session messages
if (isset($_SESSION['backup_success'])) {
    $success = $_SESSION['backup_success'];
    unset($_SESSION['backup_success']);
}
if (isset($_SESSION['backup_error'])) {
    $errors[] = $_SESSION['backup_error'];
    unset($_SESSION['backup_error']);
}
if (isset($_SESSION['restore_success'])) {
    $success = $_SESSION['restore_success'];
    unset($_SESSION['restore_success']);
}
if (isset($_SESSION['restore_errors'])) {
    $errors = array_merge($errors, $_SESSION['restore_errors']);
    unset($_SESSION['restore_errors']);
}
if (isset($_SESSION['backup_delete_success'])) {
    $success = $_SESSION['backup_delete_success'];
    unset($_SESSION['backup_delete_success']);
}
if (isset($_SESSION['backup_delete_error'])) {
    $errors[] = $_SESSION['backup_delete_error'];
    unset($_SESSION['backup_delete_error']);
}

// Get list of existing backup files
$backup_dir = __DIR__ . '/backups';
$backup_files = [];

if (is_dir($backup_dir)) {
    $files = scandir($backup_dir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $file_path = $backup_dir . '/' . $file;
            $backup_files[] = [
                'name' => $file,
                'size' => filesize($file_path),
                'date' => filemtime($file_path),
                'path' => $file_path
            ];
        }
    }
    // Sort by date, newest first
    usort($backup_files, function($a, $b) {
        return $b['date'] - $a['date'];
    });
}

// Set page title
$page_title = "Database Backup & Restore";
?>

<?php include 'includes/header.php'; ?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><i class="fas fa-database"></i> <?php echo $page_title; ?></h1>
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
      <div class="main-content">
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <!-- Information Card -->
        <div class="card card-info">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Database Backup Information</h3>
          </div>
          <div class="card-body">
            <p class="mb-2"><strong>As a Super Admin, you can generate a full system database backup.</strong></p>
            <p class="mb-2">Click the "Backup Database" button to automatically create and download a complete SQL backup file.</p>
            <p class="mb-0">A copy of the backup will also be saved in the system's backup directory for future use.</p>
            <p class="mb-0 mt-2"><strong>You may also upload a previous SQL backup file to restore the system database when needed.</strong></p>
          </div>
        </div>

        <!-- Backup Database Card -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-download"></i> Create Database Backup</h3>
          </div>
          <div class="card-body">
            <p>Generate a complete backup of the entire database. The backup file will be downloaded automatically and saved to the backup directory.</p>
            <div class="alert alert-info">
              <i class="fas fa-info-circle"></i> <strong>Note:</strong> The backup file will be automatically downloaded to your computer and also saved in the system's backup directory for future access.
            </div>
            <form method="POST" action="backup_database.php">
              <button type="submit" name="backup" class="btn btn-primary btn-lg">
                <i class="fas fa-database"></i> Backup Database
              </button>
            </form>
          </div>
        </div>

        <!-- Restore Database Card -->
        <div class="card card-warning">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-upload"></i> Restore Database</h3>
          </div>
          <div class="card-body">
            <p class="text-danger"><strong>Warning:</strong> Restoring a database will replace all current data with the data from the backup file. This action cannot be undone.</p>
            <form method="POST" action="restore_database.php" enctype="multipart/form-data">
              <div class="form-group">
                <label for="backup_file">Select SQL Backup File</label>
                <div class="input-group">
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="backup_file" name="backup_file" accept=".sql" required>
                    <label class="custom-file-label" for="backup_file">Choose file...</label>
                  </div>
                </div>
                <small class="form-text text-muted">Only .sql files are allowed. Maximum file size: 100MB</small>
              </div>
              <div class="form-group">
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input" id="confirm_restore" name="confirm_restore" required>
                  <label class="custom-control-label" for="confirm_restore">
                    I understand that this will replace all current database data
                  </label>
                </div>
              </div>
              <button type="submit" name="restore" class="btn btn-warning btn-lg">
                <i class="fas fa-upload"></i> Restore Database
              </button>
            </form>
          </div>
        </div>

        <!-- Existing Backups Card -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-folder"></i> Existing Backups</h3>
          </div>
          <div class="card-body p-0">
            <?php if (empty($backup_files)): ?>
              <div class="p-3 text-center text-muted">
                <i class="fas fa-folder-open fa-3x mb-3"></i>
                <p>No backup files found in the backup directory.</p>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered table-striped">
                  <thead>
                    <tr>
                      <th>File Name</th>
                      <th>Size</th>
                      <th>Date Created</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($backup_files as $backup): ?>
                      <tr>
                        <td><?= htmlspecialchars($backup['name']) ?></td>
                        <td><?= number_format($backup['size'] / 1024, 2) ?> KB</td>
                        <td><?= date('Y-m-d H:i:s', $backup['date']) ?></td>
                        <td>
                          <a href="download_backup.php?file=<?= urlencode($backup['name']) ?>" class="btn btn-sm btn-info" title="Download">
                            <i class="fas fa-download"></i> Download
                          </a>
                          <a href="delete_backup.php?file=<?= urlencode($backup['name']) ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this backup file?')">
                            <i class="fas fa-trash"></i> Delete
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </section>
</div>

<script>
// Update custom file input label
document.querySelector('.custom-file-input').addEventListener('change', function(e) {
    var fileName = e.target.files[0] ? e.target.files[0].name : 'Choose file...';
    e.target.nextElementSibling.textContent = fileName;
});

// Confirm restore action
document.querySelector('form[action="restore_database.php"]').addEventListener('submit', function(e) {
    if (!document.getElementById('confirm_restore').checked) {
        e.preventDefault();
        alert('Please confirm that you understand the restore action will replace all current data.');
        return false;
    }
    
    if (!confirm('Are you absolutely sure you want to restore the database? This will replace ALL current data and cannot be undone!')) {
        e.preventDefault();
        return false;
    }
});
</script>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>

