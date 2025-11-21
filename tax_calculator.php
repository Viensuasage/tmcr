<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_tax_rate':
                $tax_rate = floatval($_POST['tax_rate']) / 100; // Convert percentage to decimal
                $year = trim($_POST['year']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                try {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // If this new tax rate is being set as active, deactivate all other tax rates
                    if ($is_active == 1) {
                        $stmt = $pdo->prepare("UPDATE tax_rates SET is_active = 0, updated_at = NOW()");
                        $stmt->execute();
                    }
                    
                    // Insert the new tax rate
                    $stmt = $pdo->prepare("INSERT INTO tax_rates (tax_rate, year, is_active, created_at) VALUES (?, ?, ?, NOW())");
                    $stmt->execute([$tax_rate, $year, $is_active]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    if ($is_active == 1) {
                        $success_message = "Tax rate added successfully! All other tax rates have been deactivated.";
                    } else {
                        $success_message = "Tax rate added successfully!";
                    }
                } catch (PDOException $e) {
                    // Rollback transaction on error
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = "Error adding tax rate: " . $e->getMessage();
                }
                break;
                
            case 'update_tax_rate':
                $id = intval($_POST['id']);
                $tax_rate = floatval($_POST['tax_rate']) / 100; // Convert percentage to decimal
                $year = trim($_POST['year']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                try {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // If this tax rate is being set as active, deactivate all other tax rates
                    if ($is_active == 1) {
                        $stmt = $pdo->prepare("UPDATE tax_rates SET is_active = 0, updated_at = NOW() WHERE id != ?");
                        $stmt->execute([$id]);
                    }
                    
                    // Update the current tax rate
                    $stmt = $pdo->prepare("UPDATE tax_rates SET tax_rate = ?, year = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$tax_rate, $year, $is_active, $id]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    if ($is_active == 1) {
                        $success_message = "Tax rate updated successfully! All other tax rates have been deactivated.";
                    } else {
                        $success_message = "Tax rate updated successfully!";
                    }
                } catch (PDOException $e) {
                    // Rollback transaction on error
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = "Error updating tax rate: " . $e->getMessage();
                }
                break;
                
            case 'delete_tax_rate':
                $id = intval($_POST['id']);
                try {
                    $stmt = $pdo->prepare("DELETE FROM tax_rates WHERE id = ?");
                    $stmt->execute([$id]);
                    $success_message = "Tax rate deleted successfully!";
                } catch (PDOException $e) {
                    $error_message = "Error deleting tax rate: " . $e->getMessage();
                }
                break;

            case 'toggle_status':
                $id = intval($_POST['id']);
                $new_status = intval($_POST['new_status']);
                try {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    if ($new_status == 1) {
                        // If activating this tax rate, deactivate all others first
                        $stmt = $pdo->prepare("UPDATE tax_rates SET is_active = 0, updated_at = NOW()");
                        $stmt->execute();
                    }
                    
                    // Update the current tax rate status
                    $stmt = $pdo->prepare("UPDATE tax_rates SET is_active = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$new_status, $id]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    if ($new_status == 1) {
                        $success_message = "Tax rate activated successfully! All other tax rates have been deactivated.";
                    } else {
                        $success_message = "Tax rate deactivated successfully!";
                    }
                } catch (PDOException $e) {
                    // Rollback transaction on error
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error_message = "Error updating tax rate status: " . $e->getMessage();
                }
                break;
        }
    }
}

// Create tax_rates table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tax_rates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tax_rate DECIMAL(5,4) NOT NULL,
        year VARCHAR(4) NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
    
    // Check if table is empty and insert a sample record
    $stmt = $pdo->query("SELECT COUNT(*) FROM tax_rates");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        // Insert a sample record only if table is empty
        $stmt = $pdo->prepare("INSERT INTO tax_rates (tax_rate, year, is_active) VALUES (?, ?, ?)");
        $stmt->execute([0.01, '2024', 1]);
    }
    
} catch (PDOException $e) {
    $error_message = "Error creating table: " . $e->getMessage();
}

// Force update existing table structure (for existing installations)
try {
    // First, let's check what columns actually exist
    $stmt = $pdo->query("SHOW COLUMNS FROM tax_rates");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Check if description column exists
    $hasDescription = in_array('description', $columns);
    $hasYear = in_array('year', $columns);
    
    if ($hasDescription && !$hasYear) {
        // Rename description to year
        $pdo->exec("ALTER TABLE tax_rates CHANGE description year VARCHAR(4) NOT NULL");
        echo "<!-- Column renamed from description to year -->";
    } elseif (!$hasDescription && !$hasYear) {
        // Add year column if neither exists
        $pdo->exec("ALTER TABLE tax_rates ADD COLUMN year VARCHAR(4) NOT NULL DEFAULT '2024'");
        echo "<!-- Added year column -->";
    }
    
    // Now update all the data to proper year format
    $pdo->exec("UPDATE tax_rates SET year = '2024' WHERE year = 'Sample 1% tax rate' OR year = 'HAHHAHA' OR year = 'Sample 1%' OR year = '' OR year IS NULL");
    $pdo->exec("UPDATE tax_rates SET year = '2024' WHERE year NOT REGEXP '^[0-9]{4}$'");
    
    echo "<!-- Database migration completed -->";
    
} catch (PDOException $e) {
    echo "<!-- Migration error: " . $e->getMessage() . " -->";
    // If all else fails, try to add year column anyway
    try {
        $pdo->exec("ALTER TABLE tax_rates ADD COLUMN year VARCHAR(4) NOT NULL DEFAULT '2024'");
        $pdo->exec("UPDATE tax_rates SET year = '2024'");
    } catch (PDOException $e2) {
        echo "<!-- Final migration error: " . $e2->getMessage() . " -->";
    }
}

// Fetch tax rates
$tax_rates = [];
try {
    $stmt = $pdo->query("SELECT * FROM tax_rates ORDER BY id DESC");
    $tax_rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching tax rates: " . $e->getMessage();
}

// Get statistics
$total_tax_rates = count($tax_rates);
$active_tax_rates = count(array_filter($tax_rates, function($rate) { return ($rate['is_active'] ?? 0) == 1; }));
$inactive_tax_rates = $total_tax_rates - $active_tax_rates;

// Check if there are any active tax rates
$has_active_tax_rate = $active_tax_rates > 0;
?>

<?php include 'includes/header.php'; ?>

<style>
.content-wrapper {
    margin-left: 250px;
    transition: margin-left 0.3s;
}

.content-header {
    background: #f4f6f9;
    padding: 15px 0;
    border-bottom: 1px solid #dee2e6;
}

.breadcrumb {
    background: transparent;
    padding: 0;
    margin: 0;
}

.breadcrumb-item + .breadcrumb-item::before {
    content: ">";
    color: #6c757d;
}

.content {
    padding: 20px;
}

.card {
    box-shadow: 0 0 15px rgba(0,0,0,0.1);
    border: none;
    border-radius: 10px;
    margin-bottom: 20px;
}

.card-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    border-radius: 10px 10px 0 0 !important;
    border: none;
}

.btn-action {
    margin: 0 2px;
}

.table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
    color: #495057;
}

.table td {
    vertical-align: middle;
}

.alert {
    border-radius: 8px;
    border: none;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
}

.modal-header {
    background-color: #007bff;
    color: white;
    border-radius: 10px 10px 0 0;
}

.modal-header .close {
    color: white;
}

.status-active {
    color: #28a745;
    font-weight: bold;
}

.status-inactive {
    color: #dc3545;
    font-weight: bold;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 15px;
}

.stats-card .card-body {
    padding: 25px;
}

.stats-card h3 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 10px;
}

.stats-card p {
    font-size: 1.1rem;
    margin: 0;
    opacity: 0.9;
}

.bg-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%) !important;
    border: none;
    border-radius: 15px;
}

.bg-warning {
    background:  #007bff!important;
    border: none;
    border-radius: 15px;
}

.btn {
    border-radius: 8px;
    font-weight: 500;
    padding: 8px 16px;
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.btn-success {
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
    border: none;
}

.btn-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    border: none;
}

.btn-danger {
    background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
    border: none;
}

.btn-warning {
    background:  #007bff;
    border: none;
}

.btn-light {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    color: #495057;
}

.table-responsive {
    border-radius: 10px;
    overflow: hidden;
}

.table {
    margin-bottom: 0;
}

.table thead th {
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.85rem;
    letter-spacing: 0.5px;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
    transition: background-color 0.3s ease;
}

@media (max-width: 768px) {
    .content-wrapper {
        margin-left: 0;
    }
    
    .content {
        padding: 15px;
    }
    
    .stats-card h3 {
        font-size: 2rem;
    }
    
    .stats-card p {
        font-size: 1rem;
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
                    <h1><i class="fas fa-percentage"></i> Tax Rate Management</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active">Tax Rate Management</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Main Content -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                        </div>
                        <div class="card-body">
                            <!-- Add New Tax Rate Button -->
                            <div class="mb-4">
                                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#addTaxRateModal">
                                    <i class="fas fa-plus"></i> Add New Tax Rate
                                </button>
                            </div>

                            <!-- Tax Rates Table -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Tax Rate (%)</th>
                                            <th>Year</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($tax_rates)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    <i class="fas fa-info-circle"></i> No tax rates found. Add your first tax rate above.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($tax_rates as $rate): ?>
                                                <tr>
                                                    <td><?php echo number_format(($rate['tax_rate'] ?? 0) * 100, 2); ?>%</td>
                                                    <td><?php echo htmlspecialchars($rate['year'] ?? ''); ?></td>
                                                    <td>
                                                        <?php if (($rate['is_active'] ?? 0) == 1): ?>
                                                            <span class="status-active">
                                                                <i class="fas fa-check-circle"></i> Active
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="status-inactive">
                                                                <i class="fas fa-times-circle"></i> Inactive
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo date('M d, Y', strtotime($rate['created_at'] ?? 'now')); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-primary btn-action" 
                                                                onclick="editTaxRate(<?php echo htmlspecialchars(json_encode($rate)); ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-<?php echo ($rate['is_active'] ?? 0) == 1 ? 'warning' : 'success'; ?> btn-action" 
                                                                onclick="toggleStatus(<?php echo $rate['id'] ?? 0; ?>, <?php echo ($rate['is_active'] ?? 0) == 1 ? 0 : 1; ?>, 'Tax Rate #<?php echo $rate['id'] ?? 0; ?>')">
                                                            <i class="fas fa-<?php echo ($rate['is_active'] ?? 0) == 1 ? 'pause' : 'play'; ?>"></i>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger btn-action" 
                                                                onclick="deleteTaxRate(<?php echo $rate['id'] ?? 0; ?>, 'Tax Rate #<?php echo $rate['id'] ?? 0; ?>')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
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

<!-- Add Tax Rate Modal -->
<div class="modal fade" id="addTaxRateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Tax Rate</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_tax_rate">
                    
                    <div class="form-group">
                        <label for="tax_rate">Tax Rate (%)</label>
                        <input type="number" class="form-control" id="tax_rate" name="tax_rate" 
                               step="0.01" min="0" max="100" placeholder="e.g., 1.00" required>
                        <small class="form-text text-muted">Enter as percentage (e.g., 1 for 1%)</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Year</label>
                        <input type="number" class="form-control" id="year" name="year" 
                               min="2000" max="2030" placeholder="e.g., 2024" required>
                        <small class="form-text text-muted">Enter the year for this tax rate (e.g., 2024)</small>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" checked>
                            <label class="custom-control-label" for="is_active">Active</label>
                        </div>
                        <small class="form-text text-muted">Active tax rates will be used in calculations</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Add Tax Rate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Tax Rate Modal -->
<div class="modal fade" id="editTaxRateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Tax Rate</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_tax_rate">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="form-group">
                        <label for="edit_tax_rate">Tax Rate (%)</label>
                        <input type="number" class="form-control" id="edit_tax_rate" name="tax_rate" 
                               step="0.01" min="0" max="100" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_year">Year</label>
                        <input type="number" class="form-control" id="edit_year" name="year" 
                               min="2000" max="2030" required>
                    </div>

                    <div class="form-group">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="edit_is_active" name="is_active">
                            <label class="custom-control-label" for="edit_is_active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Tax Rate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTaxRateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="delete_tax_rate">
                    <input type="hidden" name="id" id="delete_id">
                    <p>Are you sure you want to delete the tax rate for <strong id="delete_property_type"></strong>?</p>
                    <p class="text-danger"><small>This action cannot be undone.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Toggle Status Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title"><i class="fas fa-toggle-on"></i> Toggle Status</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="id" id="toggle_id">
                    <input type="hidden" name="new_status" id="toggle_new_status">
                    <p>Are you sure you want to <strong id="toggle_action"></strong> the tax rate for <strong id="toggle_property_type"></strong>?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Wait for jQuery and Bootstrap to be loaded
$(document).ready(function() {
    console.log('Tax Calculator page loaded');
    console.log('jQuery version:', $.fn.jquery);
    console.log('Bootstrap modal available:', typeof $.fn.modal !== 'undefined');
    console.log('Bootstrap object:', typeof bootstrap !== 'undefined');
    
    // Add CSS for fallback modals
    if (typeof $.fn.modal === 'undefined') {
        const fallbackCSS = `
            <style>
            .modal.show {
                display: block !important;
            }
            .modal {
                background: rgba(0,0,0,0.5);
            }
            .modal-backdrop {
                background-color: rgba(0,0,0,0.5);
            }
            body.modal-open {
                overflow: hidden;
            }
            </style>
        `;
        $('head').append(fallbackCSS);
    }
    
    // Try to initialize modals manually if needed
    if (typeof $.fn.modal !== 'undefined') {
        console.log('Bootstrap modal is available');
    } else {
        console.error('Bootstrap modal not available - using fallback');
        // Create a simple modal fallback
        window.simpleModal = {
            show: function(modalId) {
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'block';
                    modal.classList.add('show');
                    document.body.classList.add('modal-open');
                    console.log('Simple modal shown:', modalId);
                }
            },
            hide: function(modalId) {
                const modal = document.getElementById(modalId);
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');
                    console.log('Simple modal hidden:', modalId);
                }
            }
        };
        
        // Add close functionality to modal close buttons
        $('.modal .close, .modal [data-dismiss="modal"]').click(function() {
            const modal = $(this).closest('.modal');
            if (window.simpleModal) {
                window.simpleModal.hide(modal.attr('id'));
            }
        });
        
        // Close modal when clicking outside
        $('.modal').click(function(e) {
            if (e.target === this) {
                if (window.simpleModal) {
                    window.simpleModal.hide($(this).attr('id'));
                }
            }
        });
    }
});

// Make functions globally accessible - defined after jQuery is loaded
// Also define them immediately to ensure they're available
window.editTaxRate = function(rate) {
    console.log('editTaxRate called with:', rate);
    try {
        // Check if jQuery is available
        if (typeof $ === 'undefined') {
            console.error('jQuery not available');
            alert('Page is still loading. Please wait a moment and try again.');
            return;
        }
        
        $('#edit_id').val(rate.id || 0);
        $('#edit_tax_rate').val((rate.tax_rate || 0) * 100);
        $('#edit_year').val(rate.year || '');
        $('#edit_is_active').prop('checked', (rate.is_active || 0) == 1);
        
        // Try Bootstrap modal first
        if (typeof $.fn.modal !== 'undefined') {
            $('#editTaxRateModal').modal('show');
            console.log('Edit modal should be showing (Bootstrap 3)');
        } else if (window.simpleModal) {
            // Use fallback modal
            window.simpleModal.show('editTaxRateModal');
            console.log('Edit modal should be showing (Fallback)');
        } else {
            console.error('Bootstrap modal not available');
            alert('Modal functionality not available. Please refresh the page.');
        }
    } catch (error) {
        console.error('Error in editTaxRate:', error);
        alert('Error opening edit modal: ' + error.message);
    }
};

window.deleteTaxRate = function(id, propertyType) {
    console.log('deleteTaxRate called with id:', id, 'propertyType:', propertyType);
    try {
        // Check if jQuery is available
        if (typeof $ === 'undefined') {
            console.error('jQuery not available');
            alert('Page is still loading. Please wait a moment and try again.');
            return;
        }
        
        $('#delete_id').val(id);
        $('#delete_property_type').text(propertyType);
        
        if (typeof $.fn.modal !== 'undefined') {
            $('#deleteTaxRateModal').modal('show');
            console.log('Delete modal should be showing (Bootstrap 3)');
        } else if (window.simpleModal) {
            // Use fallback modal
            window.simpleModal.show('deleteTaxRateModal');
            console.log('Delete modal should be showing (Fallback)');
        } else {
            console.error('Bootstrap modal not available');
            alert('Modal functionality not available. Please refresh the page.');
        }
    } catch (error) {
        console.error('Error in deleteTaxRate:', error);
        alert('Error opening delete modal: ' + error.message);
    }
};

window.toggleStatus = function(id, newStatus, propertyType) {
    console.log('toggleStatus called with id:', id, 'newStatus:', newStatus, 'propertyType:', propertyType);
    try {
        // Check if jQuery is available
        if (typeof $ === 'undefined') {
            console.error('jQuery not available');
            alert('Page is still loading. Please wait a moment and try again.');
            return;
        }
        
        $('#toggle_id').val(id);
        $('#toggle_new_status').val(newStatus);
        $('#toggle_property_type').text(propertyType);
        
        if (newStatus == 1) {
            $('#toggle_action').text('activate');
            $('#toggleStatusModal .modal-body p').html(
                'Are you sure you want to <strong>activate</strong> the tax rate for <strong>' + propertyType + '</strong>?<br>' +
                '<small class="text-warning"><i class="fas fa-exclamation-triangle"></i> This will deactivate all other tax rates.</small>'
            );
        } else {
            $('#toggle_action').text('deactivate');
            $('#toggleStatusModal .modal-body p').html(
                'Are you sure you want to <strong>deactivate</strong> the tax rate for <strong>' + propertyType + '</strong>?'
            );
        }
        
        if (typeof $.fn.modal !== 'undefined') {
            $('#toggleStatusModal').modal('show');
            console.log('Toggle status modal should be showing (Bootstrap 3)');
        } else if (window.simpleModal) {
            // Use fallback modal
            window.simpleModal.show('toggleStatusModal');
            console.log('Toggle status modal should be showing (Fallback)');
        } else {
            console.error('Bootstrap modal not available');
            alert('Modal functionality not available. Please refresh the page.');
        }
    } catch (error) {
        console.error('Error in toggleStatus:', error);
        alert('Error opening toggle status modal: ' + error.message);
    }
};
</script>
