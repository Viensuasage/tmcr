<?php
/**
 * Duplicate Registration Cleanup Script
 * 
 * This script identifies and removes duplicate registrations that were created
 * due to the auto-increment PIN bug that has now been fixed.
 * 
 * IMPORTANT: Review the duplicates before running the cleanup!
 */

session_start();
require 'db_connect.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    die("Access denied. Only superadmin can run this script.");
}

$action = $_GET['action'] ?? 'review';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cleanup Duplicate Registrations</title>
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            padding: 20px;
            background: #f4f6f9;
        }
        .duplicate-group {
            background: white;
            border: 2px solid #dc3545;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .registration-item {
            padding: 10px;
            margin: 5px 0;
            background: #f8f9fa;
            border-left: 3px solid #007bff;
        }
        .keep {
            border-left-color: #28a745 !important;
            background: #d4edda !important;
        }
        .remove {
            border-left-color: #dc3545 !important;
            background: #f8d7da !important;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1><i class="fas fa-broom"></i> Duplicate Registration Cleanup</h1>
        <p class="lead">This tool helps you identify and remove duplicate registrations.</p>

        <?php if ($action === 'review'): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>Review Mode:</strong> Duplicate registrations are identified by having the same:
                <ul>
                    <li>Owner name (first + last name)</li>
                    <li>Email address</li>
                    <li>Submission time (within 1 minute)</li>
                    <li>Property area</li>
                </ul>
            </div>

            <?php
            // Find potential duplicates - registrations with same owner, email, and submitted within 1 minute
            $duplicate_query = "
                SELECT 
                    pr1.id as id1,
                    pr1.fname as fname1,
                    pr1.lname as lname1,
                    pr1.email as email1,
                    pr1.pin as pin1,
                    pr1.area as area1,
                    pr1.submitted_at as submitted1,
                    pr1.status as status1,
                    pr2.id as id2,
                    pr2.fname as fname2,
                    pr2.lname as lname2,
                    pr2.email as email2,
                    pr2.pin as pin2,
                    pr2.area as area2,
                    pr2.submitted_at as submitted2,
                    pr2.status as status2,
                    ABS(TIMESTAMPDIFF(SECOND, pr1.submitted_at, pr2.submitted_at)) as time_diff
                FROM pending_registrations pr1
                JOIN pending_registrations pr2 ON 
                    pr1.id < pr2.id
                    AND pr1.fname = pr2.fname
                    AND pr1.lname = pr2.lname
                    AND pr1.email = pr2.email
                    AND pr1.area = pr2.area
                    AND ABS(TIMESTAMPDIFF(SECOND, pr1.submitted_at, pr2.submitted_at)) < 60
                WHERE pr1.status != 'cancelled' AND pr2.status != 'cancelled'
                ORDER BY pr1.submitted_at DESC
            ";
            
            $stmt = $pdo->query($duplicate_query);
            $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($duplicates)):
            ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <strong>Good news!</strong> No duplicate registrations found in the database.
                </div>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Found <?php echo count($duplicates); ?> duplicate registration(s)</strong>
                </div>

                <form method="POST" action="?action=cleanup" onsubmit="return confirm('Are you sure you want to delete the selected duplicate registrations? This action cannot be undone.');">
                    <?php foreach ($duplicates as $index => $dup): ?>
                        <div class="duplicate-group">
                            <h5><i class="fas fa-exclamation-circle text-danger"></i> Duplicate Group #<?php echo $index + 1; ?></h5>
                            <p><strong>Owner:</strong> <?php echo htmlspecialchars($dup['fname1'] . ' ' . $dup['lname1']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($dup['email1']); ?></p>
                            <p><strong>Time difference:</strong> <?php echo $dup['time_diff']; ?> seconds apart</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="registration-item keep">
                                        <h6><i class="fas fa-check text-success"></i> Registration #<?php echo $dup['id1']; ?> (KEEP - Older)</h6>
                                        <p><strong>PIN:</strong> <?php echo htmlspecialchars($dup['pin1']); ?></p>
                                        <p><strong>Area:</strong> <?php echo number_format($dup['area1'], 2); ?> sq.m</p>
                                        <p><strong>Submitted:</strong> <?php echo $dup['submitted1']; ?></p>
                                        <p><strong>Status:</strong> <span class="badge badge-<?php echo $dup['status1'] === 'pending' ? 'warning' : 'success'; ?>"><?php echo $dup['status1']; ?></span></p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="registration-item remove">
                                        <h6><i class="fas fa-times text-danger"></i> Registration #<?php echo $dup['id2']; ?> (REMOVE - Duplicate)</h6>
                                        <p><strong>PIN:</strong> <?php echo htmlspecialchars($dup['pin2']); ?></p>
                                        <p><strong>Area:</strong> <?php echo number_format($dup['area2'], 2); ?> sq.m</p>
                                        <p><strong>Submitted:</strong> <?php echo $dup['submitted2']; ?></p>
                                        <p><strong>Status:</strong> <span class="badge badge-<?php echo $dup['status2'] === 'pending' ? 'warning' : 'success'; ?>"><?php echo $dup['status2']; ?></span></p>
                                        <input type="hidden" name="delete_ids[]" value="<?php echo $dup['id2']; ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-danger btn-lg">
                            <i class="fas fa-trash"></i> Delete <?php echo count($duplicates); ?> Duplicate Registration(s)
                        </button>
                        <a href="pending_registrations.php" class="btn btn-secondary btn-lg">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            <?php endif; ?>

        <?php elseif ($action === 'cleanup' && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <?php
            $delete_ids = $_POST['delete_ids'] ?? [];
            $deleted_count = 0;
            
            if (!empty($delete_ids)) {
                try {
                    $pdo->beginTransaction();
                    
                    foreach ($delete_ids as $id) {
                        $stmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = ?");
                        if ($stmt->execute([$id])) {
                            $deleted_count++;
                        }
                    }
                    
                    $pdo->commit();
                    ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Success!</strong> Deleted <?php echo $deleted_count; ?> duplicate registration(s).
                    </div>
                    <div class="text-center">
                        <a href="pending_registrations.php" class="btn btn-primary">
                            <i class="fas fa-list"></i> Go to Pending Registrations
                        </a>
                        <a href="?action=review" class="btn btn-secondary">
                            <i class="fas fa-search"></i> Check for More Duplicates
                        </a>
                    </div>
                    <?php
                } catch (Exception $e) {
                    $pdo->rollback();
                    ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Error!</strong> Failed to delete duplicates: <?php echo htmlspecialchars($e->getMessage()); ?>
                    </div>
                    <?php
                }
            } else {
                ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>No duplicates selected for deletion.</strong>
                </div>
                <a href="?action=review" class="btn btn-primary">Back to Review</a>
                <?php
            }
            ?>
        <?php endif; ?>
    </div>
</body>
</html>

