<?php
// Only show modal content if user is superadmin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'superadmin') {
    return;
}

require 'db_connect.php';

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
$backup_dir = dirname(__DIR__) . '/backups';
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
?>

<!-- Database Backup Modal -->
<div class="modal fade" id="databaseBackupModal" tabindex="-1" role="dialog" aria-labelledby="databaseBackupModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document" style="max-width: 90%;">
    <div class="modal-content">
      <div class="modal-header bg-primary">
        <h5 class="modal-title text-white" id="databaseBackupModalLabel">
          <i class="fas fa-exchange-alt"></i> Database Backup & Restore
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" style="max-height: 80vh; overflow-y: auto;">
        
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

        <!-- Information Card (Backup Section) -->
        <div class="card card-info mb-3 backup-section">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Database Backup Information</h3>
          </div>
          <div class="card-body">
            <p class="mb-2"><strong>As a Super Admin, you can generate a full system database backup.</strong></p>
            <p class="mb-2">Click the "Backup Database" button to automatically create and download a complete SQL backup file.</p>
            <p class="mb-0">A copy of the backup will also be saved in the system's backup directory for future use.</p>
          </div>
        </div>

        <!-- Backup Database Card -->
        <div class="card card-primary mb-3 backup-section">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-download"></i> Create Database Backup</h3>
          </div>
          <div class="card-body">
            <p>Generate a complete backup of the entire database. The backup file will be downloaded automatically and saved to the backup directory.</p>
            <div class="alert alert-info">
              <i class="fas fa-info-circle"></i> <strong>Note:</strong> The backup file will be automatically downloaded to your computer and also saved in the system's backup directory for future access.
            </div>
            <form id="backupForm" method="POST">
              <button type="submit" name="backup" class="btn btn-primary btn-lg" id="backupBtn">
                <i class="fas fa-database"></i> Backup Database
              </button>
            </form>
          </div>
        </div>

        <!-- Information Card (Restore Section) -->
        <div class="card card-info mb-3 restore-section" style="display: none;">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-info-circle"></i> Database Restore Information</h3>
          </div>
          <div class="card-body">
            <p class="mb-2"><strong>As a Super Admin, you can restore the system database from a previous backup.</strong></p>
            <p class="mb-0">Upload a previous SQL backup file to restore the system database when needed.</p>
            <p class="mb-0 mt-2 text-danger"><strong>Warning:</strong> Restoring will replace all current data with the backup data. This action cannot be undone.</p>
          </div>
        </div>

        <!-- Restore Database Card -->
        <div class="card card-warning mb-3 restore-section" style="display: none;">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-upload"></i> Restore Database</h3>
          </div>
          <div class="card-body">
            <p class="text-danger"><strong>Warning:</strong> Restoring a database will replace all current data with the data from the backup file. This action cannot be undone.</p>
            <form method="POST" action="restore_database.php" enctype="multipart/form-data" id="restoreForm">
              <div class="form-group">
                <label for="backup_file_modal">Select SQL Backup File</label>
                <div class="input-group">
                  <div class="custom-file">
                    <input type="file" class="custom-file-input" id="backup_file_modal" name="backup_file" accept=".sql" required>
                    <label class="custom-file-label" for="backup_file_modal">Choose file...</label>
                  </div>
                </div>
                <small class="form-text text-muted">Only .sql files are allowed. Maximum file size: 100MB</small>
              </div>
              <div class="form-group">
                <div class="custom-control custom-checkbox">
                  <input type="checkbox" class="custom-control-input" id="confirm_restore_modal" name="confirm_restore" required>
                  <label class="custom-control-label" for="confirm_restore_modal">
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
        <div class="card existing-backups-section">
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
                <table class="table table-bordered table-striped mb-0">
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
                          <a href="download_backup.php?file=<?= urlencode($backup['name']) ?>" class="btn btn-sm btn-info" title="Download" target="_blank">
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
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">
          <i class="fas fa-times"></i> Close
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Processing Modal -->
<div class="modal fade" id="backupProcessingModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-body text-center py-5">
        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
          <span class="sr-only">Loading...</span>
        </div>
        <h5>Processing Backup...</h5>
        <p class="text-muted">Please wait while we create your database backup. This may take a few moments.</p>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {
    // Handle backup form submission with AJAX
    $('#backupForm').on('submit', function(e) {
        e.preventDefault();
        
        // Show processing modal
        $('#backupProcessingModal').modal('show');
        
        // Disable backup button
        $('#backupBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        
        // Make AJAX request to backup
        $.ajax({
            url: 'backup_database_ajax.php',
            type: 'POST',
            dataType: 'json',
            success: function(response) {
                // Hide processing modal
                $('#backupProcessingModal').modal('hide');
                
                // Re-enable backup button
                $('#backupBtn').prop('disabled', false).html('<i class="fas fa-database"></i> Backup Database');
                
                if (response.success) {
                    // Show success message first
                    var successAlert = '<div class="alert alert-success alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Success!</strong> ' + response.message + '</div>';
                    $('#databaseBackupModal .modal-body').prepend(successAlert);
                    
                    // Trigger file download with a small delay to ensure modal is updated
                    setTimeout(function() {
                        var downloadUrl = 'download_backup.php?file=' + encodeURIComponent(response.filename);
                        
                        // Use iframe method for better cross-browser compatibility
                        // This works even when programmatic downloads are blocked
                        var iframe = document.createElement('iframe');
                        iframe.style.display = 'none';
                        iframe.src = downloadUrl;
                        document.body.appendChild(iframe);
                        
                        // Also try direct link click as primary method
                        var link = document.createElement('a');
                        link.href = downloadUrl;
                        link.download = response.filename;
                        link.target = '_blank';
                        link.style.display = 'none';
                        document.body.appendChild(link);
                        link.click();
                        
                        // Clean up after download
                        setTimeout(function() {
                            if (iframe.parentNode) {
                                document.body.removeChild(iframe);
                            }
                            if (link.parentNode) {
                                document.body.removeChild(link);
                            }
                        }, 2000);
                    }, 300);
                    
                    // Refresh backup list by reloading the modal content section
                    setTimeout(function() {
                        location.reload();
                    }, 3000);
                } else {
                    // Show error message
                    var errorAlert = '<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Error!</strong> ' + (response.message || 'Failed to create backup') + '</div>';
                    $('#databaseBackupModal .modal-body').prepend(errorAlert);
                }
            },
            error: function(xhr, status, error) {
                // Hide processing modal
                $('#backupProcessingModal').modal('hide');
                
                // Re-enable backup button
                $('#backupBtn').prop('disabled', false).html('<i class="fas fa-database"></i> Backup Database');
                
                // Try to parse error response
                var errorMessage = 'Failed to create backup. Please try again.';
                try {
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        var response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMessage = response.message;
                        }
                    }
                } catch (e) {
                    // If parsing fails, use default message
                    console.error('Backup error:', status, error, xhr.responseText);
                }
                
                // Show error message
                var errorAlert = '<div class="alert alert-danger alert-dismissible fade show"><button type="button" class="close" data-dismiss="alert">&times;</button><strong>Error!</strong> ' + errorMessage + '</div>';
                $('#databaseBackupModal .modal-body').prepend(errorAlert);
            }
        });
    });
    
    // Update custom file input label
    $('#backup_file_modal').on('change', function(e) {
        var fileName = e.target.files[0] ? e.target.files[0].name : 'Choose file...';
        $(this).next('.custom-file-label').text(fileName);
    });
    
    // Confirm restore action
    $('#restoreForm').on('submit', function(e) {
        if (!$('#confirm_restore_modal').is(':checked')) {
            e.preventDefault();
            alert('Please confirm that you understand the restore action will replace all current data.');
            return false;
        }
        
        if (!confirm('Are you absolutely sure you want to restore the database? This will replace ALL current data and cannot be undone!')) {
            e.preventDefault();
            return false;
        }
        
        // Show loading indicator
        var submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Restoring...');
        
        // Form will submit normally and redirect
        // The page will reload after restore completes
    });
    
    // Refresh modal content when opened - reload page to get fresh backup list
    $('#databaseBackupModal').on('show.bs.modal', function(e) {
        // Check if we need to refresh (e.g., after backup/restore operations)
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('backup_restored') || urlParams.has('backup_created')) {
            // Reload the page to show updated backup list
            setTimeout(function() {
                window.location.href = window.location.pathname;
            }, 100);
        }
        
        // Show/hide sections based on which icon was clicked
        var trigger = $(e.relatedTarget);
        var section = trigger.data('section');
        
        if (section === 'backup') {
            // Show only backup section
            $('.backup-section').show();
            $('.restore-section').hide();
            $('.existing-backups-section').show();
        } else if (section === 'restore') {
            // Show only restore section
            $('.backup-section').hide();
            $('.restore-section').show();
            $('.existing-backups-section').show();
        } else {
            // Show both sections (default)
            $('.backup-section').show();
            $('.restore-section').show();
            $('.existing-backups-section').show();
        }
    });
});
</script>

