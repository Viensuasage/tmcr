<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Fetch owners for dropdown
$owners = $pdo->query("SELECT Owner_ID, Fname, Mname, Lname FROM owner ORDER BY Lname ASC")->fetchAll(PDO::FETCH_ASSOC);

// Get selected owner
$selectedOwnerId = $_GET['owner_id'] ?? null;
$selectedYear = $_GET['year'] ?? date('Y');

// Get latest tax rate for the year
$rateStmt = $pdo->prepare("SELECT tax_rate FROM tax_rates WHERE year = ? ORDER BY year DESC LIMIT 1");
$rateStmt->execute([$selectedYear]);
$taxRate = $rateStmt->fetchColumn();

$properties = [];
$totalTaxDue = 0;

if ($selectedOwnerId) {
    $stmt = $pdo->prepare("SELECT * FROM property WHERE Owner_ID = ?");
    $stmt->execute([$selectedOwnerId]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($properties as &$property) {
        $classification = strtolower(trim($property['Classification']));
        $area = (float)$property['Area'];

        // FMV per classification (optional: replace with DB table)
        $fmvPerSqm = match ($classification) {
            'residential' => 1000,
            'building' => 1500,
            'agricultural' => 800,
            'commercial/industrial' => 2000,
            default => 1000
        };

        $fmv = $fmvPerSqm * $area;

        // Fetch assessment level
        $assessStmt = $pdo->prepare("SELECT assessment_level FROM assessment_levels 
            WHERE LOWER(property_type) = ? AND ? BETWEEN min_value AND max_value AND effectivity_year = ? LIMIT 1");
        $assessStmt->execute([$classification, $fmv, $selectedYear]);
        $assessmentLevel = $assessStmt->fetchColumn();

        $assessedValue = $assessmentLevel ? $fmv * $assessmentLevel : 0;
        $annualTax = $assessedValue * $taxRate;

        $property['FMV'] = number_format($fmv, 2);
        $property['Assessment_Level'] = $assessmentLevel ? $assessmentLevel * 100 : 'N/A';
        $property['Assessed_Value'] = number_format($assessedValue, 2);
        $property['Annual_Tax'] = number_format($annualTax, 2);

        $totalTaxDue += $annualTax;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Automated Tax Computation</title>
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <style>
    .card-header { background: #FFD700; font-weight: bold; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <?php include 'navbar.php'; ?>
  <?php include 'includes/sidebar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Automated Tax Computation</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="card">
          <div class="card-header">Select Owner and Year</div>
          <div class="card-body">
            <form method="get">
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label>Owner:</label>
                  <select name="owner_id" class="form-control" required>
                    <option value="">-- Select Owner --</option>
                    <?php foreach ($owners as $o): ?>
                      <option value="<?= $o['Owner_ID'] ?>" <?= ($selectedOwnerId == $o['Owner_ID']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars("{$o['Fname']} {$o['Mname']} {$o['Lname']}") ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="form-group col-md-4">
                  <label>Year:</label>
                  <input type="number" name="year" class="form-control" value="<?= $selectedYear ?>" required>
                </div>
                <div class="form-group col-md-2 d-flex align-items-end">
                  <button class="btn btn-primary btn-block">View</button>
                </div>
              </div>
            </form>

            <?php if ($selectedOwnerId && $properties): ?>
              <h4 class="mt-4">Computation Details</h4>
              <table class="table table-bordered table-hover">
                <thead>
                  <tr>
                    <th>TD No</th>
                    <th>Classification</th>
                    <th>Area (sqm)</th>
                    <th>FMV</th>
                    <th>Assessment Level (%)</th>
                    <th>Assessed Value</th>
                    <th>Annual Tax (₱)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($properties as $p): ?>
                    <tr>
                      <td><?= $p['TD_No'] ?></td>
                      <td><?= ucfirst($p['Classification']) ?></td>
                      <td><?= $p['Area'] ?></td>
                      <td><?= $p['FMV'] ?></td>
                      <td><?= $p['Assessment_Level'] ?></td>
                      <td><?= $p['Assessed_Value'] ?></td>
                      <td><?= $p['Annual_Tax'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
              <div class="alert alert-info font-weight-bold">
                Total Tax Due: ₱<?= number_format($totalTaxDue, 2) ?>
              </div>
            <?php elseif ($selectedOwnerId): ?>
              <p>No property records found for this owner.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </div>

  <?php include 'includes/footer.php'; ?>
</div>
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
</body>
</html>
