<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$page_title = "Test Pending Registrations";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <h1><?php echo $page_title; ?></h1>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Database Test</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        try {
                            // Test database connection
                            echo "<p><strong>Database Connection:</strong> ✅ Connected</p>";
                            
                            // Check if table exists
                            $table_check = $pdo->query("SHOW TABLES LIKE 'pending_registrations'");
                            if ($table_check->rowCount() > 0) {
                                echo "<p><strong>Table pending_registrations:</strong> ✅ Exists</p>";
                                
                                // Count records
                                $count_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations");
                                $total_count = $count_query->fetchColumn();
                                echo "<p><strong>Total Records:</strong> {$total_count}</p>";
                                
                                // Check pending records
                                $pending_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations WHERE status = 'pending'");
                                $pending_count = $pending_query->fetchColumn();
                                echo "<p><strong>Pending Records:</strong> {$pending_count}</p>";
                                
                                // Show sample record
                                if ($total_count > 0) {
                                    $sample_query = $pdo->query("SELECT * FROM pending_registrations LIMIT 1");
                                    $sample = $sample_query->fetch(PDO::FETCH_ASSOC);
                                    echo "<p><strong>Sample Record ID:</strong> {$sample['id']}</p>";
                                    echo "<p><strong>Sample Record Name:</strong> {$sample['fname']} {$sample['lname']}</p>";
                                }
                            } else {
                                echo "<p><strong>Table pending_registrations:</strong> ❌ Does not exist</p>";
                            }
                        } catch (Exception $e) {
                            echo "<p><strong>Database Error:</strong> ❌ " . $e->getMessage() . "</p>";
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>JavaScript Test</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-primary" onclick="testViewDetails()">Test viewDetails Function</button>
                        <button class="btn btn-info" onclick="testModal()">Test Modal</button>
                        <button class="btn btn-warning" onclick="checkElements()">Check Elements</button>
                        
                        <div id="testResults" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Test Modal -->
        <div class="modal fade" id="testModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Test Modal</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body" id="testModalContent">
                        This is a test modal content.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        function testViewDetails() {
            const results = document.getElementById('testResults');
            results.innerHTML = '<div class="alert alert-info">Testing viewDetails function...</div>';
            
            try {
                // Test if function exists
                if (typeof window.viewDetails === 'function') {
                    results.innerHTML += '<div class="alert alert-success">✅ viewDetails function exists</div>';
                    
                    // Test with a dummy ID
                    window.viewDetails(999);
                } else {
                    results.innerHTML += '<div class="alert alert-danger">❌ viewDetails function not found</div>';
                }
            } catch (error) {
                results.innerHTML += '<div class="alert alert-danger">❌ Error: ' + error.message + '</div>';
            }
        }
        
        function testModal() {
            const results = document.getElementById('testResults');
            try {
                $('#testModal').modal('show');
                results.innerHTML += '<div class="alert alert-success">✅ Modal opened successfully</div>';
            } catch (error) {
                results.innerHTML += '<div class="alert alert-danger">❌ Modal error: ' + error.message + '</div>';
            }
        }
        
        function checkElements() {
            const results = document.getElementById('testResults');
            const elements = ['testModal', 'testModalContent'];
            
            let html = '<div class="alert alert-info">Checking elements...</div>';
            elements.forEach(elementId => {
                const element = document.getElementById(elementId);
                if (element) {
                    html += '<div class="alert alert-success">✅ ' + elementId + ' found</div>';
                } else {
                    html += '<div class="alert alert-danger">❌ ' + elementId + ' not found</div>';
                }
            });
            
            results.innerHTML = html;
        }
        
        // Global error handler
        window.addEventListener('error', function(event) {
            console.error('Global error:', event.error);
            const results = document.getElementById('testResults');
            results.innerHTML += '<div class="alert alert-danger">❌ JavaScript Error: ' + event.message + '</div>';
        });
    </script>
</body>
</html>
