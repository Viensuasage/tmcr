<?php
/**
 * Owner Duplicate Checker - Diagnostic Tool
 * Shows which owner records should be consolidated
 */

session_start();
require 'db_connect.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    die("Access denied. Only admins can run this script.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Duplicate Checker</title>
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body { padding: 20px; background: #f4f6f9; }
        .group { background: white; border: 2px solid #007bff; border-radius: 8px; padding: 15px; margin-bottom: 20px; }
        .owner-record { padding: 10px; margin: 5px 0; background: #f8f9fa; border-left: 3px solid #28a745; }
        .duplicate { border-left-color: #dc3545 !important; background: #fff3cd !important; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h1><i class="fas fa-search"></i> Owner Duplicate Analysis</h1>
        <p class="lead">This shows how owners are grouped by normalized Name + Address</p>

        <?php
        // Find groups of owners with same normalized name and address
        $query = "
            SELECT 
                GROUP_CONCAT(o.owner_id ORDER BY o.owner_id SEPARATOR ', ') as owner_ids,
                COUNT(*) as duplicate_count,
                MAX(o.Fname) as Fname,
                MAX(o.Mname) as Mname,
                MAX(o.Lname) as Lname,
                MAX(o.Address) as Address,
                GROUP_CONCAT(DISTINCT o.TDN SEPARATOR '; ') as TDNs,
                GROUP_CONCAT(DISTINCT o.PIN SEPARATOR '; ') as PINs,
                TRIM(LOWER(o.Fname)) as norm_fname,
                TRIM(LOWER(o.Mname)) as norm_mname,
                TRIM(LOWER(o.Lname)) as norm_lname,
                TRIM(LOWER(REPLACE(REPLACE(o.Address, '  ', ' '), ',', ''))) as norm_address
            FROM owner o
            WHERE o.owner_id > 0
            GROUP BY TRIM(LOWER(o.Fname)), TRIM(LOWER(o.Mname)), TRIM(LOWER(o.Lname)), TRIM(LOWER(REPLACE(REPLACE(o.Address, '  ', ' '), ',', '')))
            ORDER BY duplicate_count DESC, MAX(o.Fname), MAX(o.Lname)
        ";
        
        $stmt = $pdo->query($query);
        $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $consolidated_count = 0;
        $total_groups = count($groups);
        
        foreach ($groups as $group) {
            if ($group['duplicate_count'] > 1) {
                $consolidated_count++;
            }
        }
        ?>

        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>Analysis Results:</strong><br>
            Total unique owner groups (after consolidation): <strong><?php echo $total_groups; ?></strong><br>
            Groups with duplicates (will be consolidated): <strong><?php echo $consolidated_count; ?></strong>
        </div>

        <?php if ($consolidated_count > 0): ?>
            <h3><i class="fas fa-users"></i> Groups with Multiple Records (Will Be Consolidated)</h3>
            <?php foreach ($groups as $index => $group): ?>
                <?php if ($group['duplicate_count'] > 1): ?>
                    <div class="group">
                        <h5>
                            <i class="fas fa-user"></i> 
                            <?php echo htmlspecialchars($group['Fname'] . ' ' . ($group['Mname'] ?? '') . ' ' . $group['Lname']); ?>
                        </h5>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($group['Address']); ?></p>
                        <p><strong>Normalized Name:</strong> <?php echo htmlspecialchars($group['norm_fname'] . ' ' . $group['norm_mname'] . ' ' . $group['norm_lname']); ?></p>
                        <p><strong>Normalized Address:</strong> <?php echo htmlspecialchars($group['norm_address']); ?></p>
                        <p><strong>Number of duplicate records:</strong> <span class="badge badge-danger"><?php echo $group['duplicate_count']; ?></span></p>
                        <p><strong>Owner IDs being consolidated:</strong> <?php echo htmlspecialchars($group['owner_ids']); ?></p>
                        <p><strong>All TDNs:</strong> <?php echo htmlspecialchars($group['TDNs'] ?: 'None'); ?></p>
                        <p><strong>All PINs:</strong> <?php echo htmlspecialchars($group['PINs'] ?: 'None'); ?></p>
                        
                        <div class="alert alert-success">
                            <i class="fas fa-check"></i> These <?php echo $group['duplicate_count']; ?> records will appear as <strong>1 consolidated row</strong> in Owner Management
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <strong>No duplicates found!</strong> All owner records are unique by name and address.
            </div>
        <?php endif; ?>

        <h3><i class="fas fa-list"></i> All Owner Groups (After Consolidation)</h3>
        <p>This is how owner records will appear in Owner Management (showing first 20):</p>
        
        <?php
        $display_limit = min(20, count($groups));
        for ($i = 0; $i < $display_limit; $i++):
            $group = $groups[$i];
        ?>
            <div class="owner-record <?php echo $group['duplicate_count'] > 1 ? 'duplicate' : ''; ?>">
                <strong><?php echo htmlspecialchars($group['Fname'] . ' ' . ($group['Mname'] ?? '') . ' ' . $group['Lname']); ?></strong><br>
                <small>
                    Address: <?php echo htmlspecialchars($group['Address']); ?><br>
                    TDNs: <?php echo htmlspecialchars($group['TDNs'] ?: 'None'); ?><br>
                    Owner IDs: <?php echo htmlspecialchars($group['owner_ids']); ?>
                    <?php if ($group['duplicate_count'] > 1): ?>
                        <span class="badge badge-warning"><?php echo $group['duplicate_count']; ?> records consolidated</span>
                    <?php endif; ?>
                </small>
            </div>
        <?php endfor; ?>

        <div class="text-center mt-4">
            <a href="owner_management.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Owner Management
            </a>
        </div>
    </div>
</body>
</html>

