<?php
session_start();
require 'db_connect.php';

// Check if admin
if (!isset($_SESSION['user_id'])) {
    die("Access denied. Admin only.");
}

$message = '';

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $property_id = $_POST['property_id'];
    $owner_id = $_POST['owner_id'];
    
    $stmt = $pdo->prepare("UPDATE pending_registrations SET submitted_by_owner_id = ? WHERE id = ?");
    $stmt->execute([$owner_id, $property_id]);
    
    $message = "Property assigned successfully!";
}

// Get all property owners
$owners = $pdo->query("SELECT id, first_name, middle_name, last_name, email FROM property_owners ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);

// Get all approved properties
$properties = $pdo->query("
    SELECT id, tdn, pin, fname, mname, lname, barangay, submitted_by_owner_id 
    FROM pending_registrations 
    WHERE status = 'approved' 
    ORDER BY id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Assign Properties to Owner Accounts</title>
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body { padding: 20px; font-family: Arial, sans-serif; }
        .property-row { padding: 15px; border: 1px solid #ddd; margin-bottom: 10px; background: #f9f9f9; }
        .assigned { background: #d4edda !important; }
        select, button { padding: 8px; margin: 5px; }
        .btn-assign { background: #007bff; color: white; border: none; padding: 8px 20px; cursor: pointer; }
        .btn-assign:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1><i class="fas fa-link"></i> Assign Properties to Owner Accounts</h1>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <p><strong>Total Approved Properties:</strong> <?php echo count($properties); ?></p>
    <p><strong>Property Owner Accounts:</strong> <?php echo count($owners); ?></p>
    
    <hr>
    
    <h3>Properties List:</h3>
    
    <?php foreach ($properties as $prop): ?>
        <div class="property-row <?php echo !empty($prop['submitted_by_owner_id']) ? 'assigned' : ''; ?>">
            <form method="POST" style="display: flex; align-items: center; gap: 15px;">
                <input type="hidden" name="property_id" value="<?php echo $prop['id']; ?>">
                
                <div style="flex: 1;">
                    <strong>TDN:</strong> <?php echo htmlspecialchars($prop['tdn']); ?> |
                    <strong>PIN:</strong> <?php echo htmlspecialchars($prop['pin']); ?><br>
                    <strong>Property Owner Name:</strong> <?php echo htmlspecialchars($prop['fname'] . ' ' . $prop['mname'] . ' ' . $prop['lname']); ?> |
                    <strong>Barangay:</strong> <?php echo htmlspecialchars($prop['barangay']); ?>
                </div>
                
                <div style="width: 300px;">
                    <select name="owner_id" class="form-control" required>
                        <option value="">Select Owner Account</option>
                        <?php foreach ($owners as $owner): ?>
                            <option value="<?php echo $owner['id']; ?>" 
                                <?php echo ($prop['submitted_by_owner_id'] == $owner['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($owner['first_name'] . ' ' . $owner['last_name'] . ' (' . $owner['email'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" name="assign" class="btn-assign">
                    <?php echo !empty($prop['submitted_by_owner_id']) ? 'Reassign' : 'Assign'; ?>
                </button>
                
                <?php if (!empty($prop['submitted_by_owner_id'])): ?>
                    <span class="badge badge-success">✓ Assigned</span>
                <?php endif; ?>
            </form>
        </div>
    <?php endforeach; ?>
    
    <hr>
    <p><a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a></p>
</body>
</html>
