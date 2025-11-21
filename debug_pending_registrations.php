<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has appropriate role
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if (!in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    $_SESSION['error'] = "Access denied. You don't have permission to view this page.";
    header("Location: dashboard.php");
    exit;
}

$page_title = "Debug Pending Registrations";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .debug-section { margin-bottom: 30px; }
        .debug-result { margin: 10px 0; padding: 10px; border-radius: 5px; }
        .success { background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .error { background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
        .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; }
        .info { background-color: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; }
    </style>
</head>
<body>
    <div class="container mt-5">
        <h1><?php echo $page_title; ?></h1>
        
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>System Diagnostics</h5>
                    </div>
                    <div class="card-body">
                        <div id="debugResults">
                            <div class="text-center">
                                <i class="fas fa-spinner fa-spin fa-2x"></i>
                                <p>Running diagnostics...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Test Functions</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-primary btn-block mb-2" onclick="testViewDetails()">Test viewDetails Function</button>
                        <button class="btn btn-info btn-block mb-2" onclick="testModal()">Test Modal</button>
                        <button class="btn btn-warning btn-block mb-2" onclick="checkElements()">Check Elements</button>
                        <button class="btn btn-success btn-block mb-2" onclick="testDatabase()">Test Database</button>
                        <button class="btn btn-secondary btn-block" onclick="runFullDiagnostic()">Run Full Diagnostic</button>
                        
                        <div id="testResults" class="mt-3"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="pending_registrations.php" class="btn btn-primary btn-block mb-2">Go to Pending Registrations</a>
                        <a href="dashboard.php" class="btn btn-secondary btn-block mb-2">Go to Dashboard</a>
                        <button class="btn btn-warning btn-block mb-2" onclick="clearConsole()">Clear Console</button>
                        <button class="btn btn-danger btn-block" onclick="location.reload()">Refresh Page</button>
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
        // Run diagnostics when page loads
        document.addEventListener('DOMContentLoaded', function() {
            runFullDiagnostic();
        });
        
        function runFullDiagnostic() {
            const results = document.getElementById('debugResults');
            results.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p>Running diagnostics...</p></div>';
            
            let html = '';
            
            // 1. Check PHP Session
            html += '<div class="debug-section">';
            html += '<h6><i class="fas fa-user"></i> PHP Session Check</h6>';
            html += '<div class="debug-result success">✅ User ID: <?php echo $_SESSION['user_id'] ?? 'Not set'; ?></div>';
            html += '<div class="debug-result success">✅ User Role: <?php echo $_SESSION['user_role'] ?? 'Not set'; ?></div>';
            html += '</div>';
            
            // 2. Check Database Connection
            html += '<div class="debug-section">';
            html += '<h6><i class="fas fa-database"></i> Database Connection Check</h6>';
            <?php
            try {
                $test_query = $pdo->query("SELECT 1");
                echo "html += '<div class=\"debug-result success\">✅ Database connection successful</div>';";
                
                // Check if table exists
                $table_check = $pdo->query("SHOW TABLES LIKE 'pending_registrations'");
                if ($table_check->rowCount() > 0) {
                    echo "html += '<div class=\"debug-result success\">✅ Table pending_registrations exists</div>';";
                    
                    // Count records
                    $count_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations");
                    $total_count = $count_query->fetchColumn();
                    echo "html += '<div class=\"debug-result info\">📊 Total records: {$total_count}</div>';";
                    
                    // Check pending records
                    $pending_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations WHERE status = 'pending'");
                    $pending_count = $pending_query->fetchColumn();
                    echo "html += '<div class=\"debug-result info\">📊 Pending records: {$pending_count}</div>';";
                    
                    if ($total_count == 0) {
                        echo "html += '<div class=\"debug-result warning\">⚠️ No records found - this might cause the error</div>';";
                    }
                } else {
                    echo "html += '<div class=\"debug-result error\">❌ Table pending_registrations does not exist</div>';";
                }
            } catch (Exception $e) {
                echo "html += '<div class=\"debug-result error\">❌ Database error: " . addslashes($e->getMessage()) . "</div>';";
            }
            ?>
            html += '</div>';
            
            // 3. Check JavaScript Environment
            html += '<div class="debug-section">';
            html += '<h6><i class="fas fa-code"></i> JavaScript Environment Check</h6>';
            html += '<div class="debug-result info">🌐 User Agent: ' + navigator.userAgent + '</div>';
            html += '<div class="debug-result info">📱 Screen: ' + screen.width + 'x' + screen.height + '</div>';
            html += '<div class="debug-result info">🔧 Document Ready State: ' + document.readyState + '</div>';
            html += '</div>';
            
            // 4. Check Required Libraries
            html += '<div class="debug-section">';
            html += '<h6><i class="fas fa-box"></i> Required Libraries Check</h6>';
            if (typeof $ !== 'undefined') {
                html += '<div class="debug-result success">✅ jQuery loaded</div>';
                if (typeof $.fn.modal !== 'undefined') {
                    html += '<div class="debug-result success">✅ jQuery Modal plugin available</div>';
                } else {
                    html += '<div class="debug-result error">❌ jQuery Modal plugin not available</div>';
                }
            } else {
                html += '<div class="debug-result error">❌ jQuery not loaded</div>';
            }
            
            if (typeof bootstrap !== 'undefined') {
                html += '<div class="debug-result success">✅ Bootstrap loaded</div>';
                if (typeof bootstrap.Modal !== 'undefined') {
                    html += '<div class="debug-result success">✅ Bootstrap Modal available</div>';
                } else {
                    html += '<div class="debug-result error">❌ Bootstrap Modal not available</div>';
                }
            } else {
                html += '<div class="debug-result error">❌ Bootstrap not loaded</div>';
            }
            html += '</div>';
            
            // 5. Recommendations
            html += '<div class="debug-section">';
            html += '<h6><i class="fas fa-lightbulb"></i> Recommendations</h6>';
            <?php
            try {
                $count_query = $pdo->query("SELECT COUNT(*) FROM pending_registrations");
                $total_count = $count_query->fetchColumn();
                if ($total_count == 0) {
                    echo "html += '<div class=\"debug-result warning\">💡 Create a sample registration record to test the system</div>';";
                }
            } catch (Exception $e) {
                echo "html += '<div class=\"debug-result error\">💡 Fix database connection issues first</div>';";
            }
            ?>
            html += '<div class="debug-result info">💡 Check browser console for JavaScript errors</div>';
            html += '<div class="debug-result info">💡 Ensure all required elements exist in the DOM</div>';
            html += '</div>';
            
            results.innerHTML = html;
        }
        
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
        
        function testDatabase() {
            const results = document.getElementById('testResults');
            results.innerHTML = '<div class="alert alert-info">Testing database connection...</div>';
            
            // Test AJAX call to get_registration_details.php
            fetch('get_registration_details.php?id=1')
                .then(response => {
                    results.innerHTML += '<div class="alert alert-info">Response status: ' + response.status + '</div>';
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        results.innerHTML += '<div class="alert alert-danger">❌ Database error: ' + data.error + '</div>';
                    } else {
                        results.innerHTML += '<div class="alert alert-success">✅ Database test successful!</div>';
                    }
                })
                .catch(error => {
                    results.innerHTML += '<div class="alert alert-danger">❌ Database test error: ' + error.message + '</div>';
                });
        }
        
        function clearConsole() {
            console.clear();
            document.getElementById('testResults').innerHTML = '';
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
