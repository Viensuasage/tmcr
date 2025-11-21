<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$page_title = "Tax Computation";
include 'includes/header.php';

// Fetch all owners
$owners = $pdo->query("SELECT Owner_ID, Fname, Mname, Lname FROM owner ORDER BY Lname ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch current tax rate
$taxRateStmt = $pdo->query("SELECT tax_rate FROM tax_rates ORDER BY year DESC LIMIT 1");
$taxRate = $taxRateStmt->fetchColumn();

$selectedOwnerId = $_GET['owner_id'] ?? null;
$properties = [];
$totalTaxDue = 0;

if ($selectedOwnerId) {
    $stmt = $pdo->prepare("SELECT * FROM property WHERE Owner_ID = ?");
    $stmt->execute([$selectedOwnerId]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($properties as &$property) {
        $classification = strtolower(trim($property['Classification']));
        $area = (float)$property['Area'];

        $fmvPerSqm = match ($classification) {
            'residential' => 1000,
            'building' => 1500,
            'agricultural' => 800,
            default => 1000
        };

        $fmv = $fmvPerSqm * $area;

        $levelStmt = $pdo->prepare("
            SELECT assessment_level FROM assessment_levels
            WHERE LOWER(property_type) = ? AND ? BETWEEN min_value AND max_value
            LIMIT 1
        ");
        $levelStmt->execute([$classification, $fmv]);
        $assessmentLevel = $levelStmt->fetchColumn() ?? 0;

        $assessedValue = $fmv * ($assessmentLevel / 100);
        $annualTax = $assessedValue * $taxRate;

        $property['FMV'] = number_format($fmv, 2);
        $property['Assessment_Level'] = $assessmentLevel;
        $property['Assessed_Value'] = number_format($assessedValue, 2);
        $property['Annual_Tax'] = number_format($annualTax, 2);

        $totalTaxDue += $annualTax;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TMCR & GIS | Dashboard</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=fallback">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <style>
    :root {
      --primary-blue: #1e88e5;
      --light-blue: #90caf9;
      --sky-blue: #87CEEB;
      --light-yellow: #FFFACD;
      --gold: #FFD700;
      --light-gray: #f8f9fa;
    }
    
    body { 
      background: linear-gradient(to bottom, #f0f8ff, #e6f7ff);
      font-family: 'Source Sans Pro', sans-serif;
    }

    /* Non-scrollable Sidebar */
    .main-sidebar {
      overflow: hidden !important;
    }

    .main-sidebar .sidebar {
      overflow: visible !important;
    }
    
    .main-header, .main-sidebar, .main-footer { 
      background-color: var(--sky-blue) !important; 
      border-color: var(--light-blue);
    }
    
    .brand-link { 
      background-color: var(--primary-blue) !important; 
      color: white !important;
      border-bottom: 2px solid var(--gold);
    }
    
    .brand-link .brand-text { 
      font-weight: bold; 
      font-size: 1.2rem; 
      text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
    }
    
    /* Sidebar: follow global uniform style */
    .nav-sidebar .nav-item>.nav-link { }
    .nav-sidebar .nav-item>.nav-link.active { 
      background-color: #007bff !important; 
      color: #ffffff !important; 
      box-shadow: none !important;
    }
    
    .info-box { 
      border-radius: 10px; 
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      border: 1px solid rgba(0,0,0,0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      background: white;
      overflow: hidden;
    }
    
    .info-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }
    
    .info-box-icon {
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: white;
    }
    
    .card {
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      border: none;
      overflow: hidden;
    }
    
    .card-header {
      background: linear-gradient(to right, var(--primary-blue), var(--sky-blue));
      color: white;
      font-weight: bold;
      border-radius: 10px 10px 0 0 !important;
    }
    
    .dashboard-title {
      color: var(--primary-blue);
      text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
      border-bottom: 2px solid var(--light-yellow);
      padding-bottom: 10px;
      margin-bottom: 20px;
    }
    
    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: var(--primary-blue);
    }
    
    .stat-label {
      font-size: 1rem;
      color: #555;
      font-weight: 600;
    }
    
    .progress {
      height: 8px;
      border-radius: 4px;
    }
    
    .recent-transaction {
      border-left: 3px solid var(--primary-blue);
      padding-left: 10px;
      margin-bottom: 15px;
      transition: all 0.3s;
    }
    
    .recent-transaction:hover {
      background-color: #e3f2fd;
      transform: translateX(5px);
    }
    
    .chart-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      height: 100%;
    }
    
    .system-status {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }
    
    .status-indicator {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      margin-right: 10px;
    }
    
    .status-online { background-color: #4CAF50; }
    .status-warning { background-color: #FFC107; }
    .status-offline { background-color: #F44336; }
    
    .quick-links {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
      margin-top: 20px;
    }
    
    .quick-link {
      background: white;
      border-radius: 8px;
      padding: 15px;
      text-align: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      transition: all 0.3s;
      border: 1px solid #e0e0e0;
    }
    
    .quick-link:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      border-color: var(--primary-blue);
    }
    
    .quick-link i {
      font-size: 1.8rem;
      color: var(--primary-blue);
      margin-bottom: 10px;
    }
    
    .quick-link span {
      display: block;
      font-weight: 600;
      color: #333;
    }
  </style>
  <link rel="stylesheet" href="dist/css/custom.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="dist/img/AdminLTELogo.png" alt="Logo" height="60" width="60">
  </div>
  <nav class="main-header navbar navbar-expand navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
      </li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item">
        <a class="nav-link" href="?logout=1"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </li>
    </ul>
  </nav>

  <?php include 'includes/sidebar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h2>Owner Tax Computation</h2>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">

        <?php if (isset($_GET['saved']) && $_GET['saved'] == 1): ?>
          <div class="alert alert-success">Transaction saved successfully!</div>
        <?php endif; ?>

        <form method="GET" class="form-inline mb-4">
          <label class="mr-2">Select Owner:</label>
          <select name="owner_id" class="form-control mr-2" required>
            <option value="">-- Select --</option>
            <?php foreach ($owners as $owner): ?>
              <option value="<?= $owner['Owner_ID'] ?>" <?= ($selectedOwnerId == $owner['Owner_ID']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($owner['Lname'] . ", " . $owner['Fname'] . " " . $owner['Mname']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">View Tax</button>
        </form>

        <?php if ($selectedOwnerId && count($properties) > 0): ?>
          <table class="table table-bordered bg-white">
            <thead class="thead-dark">
              <tr>
                <th>Location</th>
                <th>Area (sqm)</th>
                <th>Classification</th>
                <th>FMV</th>
                <th>Assessment Level (%)</th>
                <th>Assessed Value</th>
                <th>Annual Tax</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($properties as $prop): ?>
                <tr>
                  <td><?= htmlspecialchars($prop['Location'] ?? 'N/A') ?></td>
                  <td><?= number_format($prop['Area'], 2) ?></td>
                  <td><?= htmlspecialchars($prop['Classification']) ?></td>
                  <td>₱<?= $prop['FMV'] ?></td>
                  <td><?= $prop['Assessment_Level'] ?></td>
                  <td>₱<?= $prop['Assessed_Value'] ?></td>
                  <td>₱<?= $prop['Annual_Tax'] ?></td>
                </tr>
              <?php endforeach; ?>
              <tr class="table-success font-weight-bold">
                <td colspan="6" class="text-right">Total Tax Due:</td>
                <td>₱<?= number_format($totalTaxDue, 2) ?></td>
              </tr>
            </tbody>
          </table>

          <form method="POST" action="save_transaction.php">
            <input type="hidden" name="owner_id" value="<?= $selectedOwnerId ?>">
            <input type="hidden" name="tax_year" value="<?= date('Y') ?>">
            <button type="submit" class="btn btn-success">Save All as Transaction</button>
          </form>
        <?php elseif ($selectedOwnerId): ?>
          <div class="alert alert-warning">No properties found for this owner.</div>
        <?php endif; ?>

      </div>
    </section>
  </div>

</div>
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
