<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

$page_title = "Tax Rate Settings";
include 'includes/header.php';

// Insert new tax rate
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $rate = $_POST['rate'];
    $year = $_POST['effectivity_year'];

    $stmt = $pdo->prepare("INSERT INTO tax_rates (rate, effectivity_year) VALUES (?, ?)");
    $stmt->execute([$rate, $year]);
    header("Location: tax_rate_settings.php");
    exit;
}

// Delete tax rate
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM tax_rates WHERE id = ?");
    $stmt->execute([$_GET['delete_id']]);
    header("Location: tax_rate_settings.php");
    exit;
}

$rates = $pdo->query("SELECT * FROM tax_rates ORDER BY effectivity_year DESC")->fetchAll();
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
  <link rel="stylesheet" href="dist/css/custom.css">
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
      <h1>Tax Rate Settings</h1>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <div class="card">
        <div class="card-header bg-info">
          <h3 class="card-title">Add New Tax Rate</h3>
        </div>
        <div class="card-body">
          <form method="POST">
            <div class="form-row">
              <div class="form-group col-md-5">
                <label>Tax Rate (%)</label>
                <input type="number" step="0.01" name="rate" class="form-control" required>
              </div>
              <div class="form-group col-md-5">
                <label>Year</label>
                <input type="number" name="effectivity_year" class="form-control" value="<?= date('Y') ?>" required>
              </div>
              <div class="form-group col-md-2 d-flex align-items-end">
                <button type="submit" name="add" class="btn btn-primary btn-block">Add</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header bg-secondary">
          <h3 class="card-title">Existing Tax Rates</h3>
        </div>
        <div class="card-body p-0">
          <table class="table table-bordered mb-0">
            <thead class="thead-dark">
              <tr>
                <th>Rate (%)</th>
                <th>Year</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rates as $rate): ?>
              <tr>
                <td><?= number_format($rate['rate'], 2) ?></td>
                <td><?= $rate['effectivity_year'] ?></td>
                <td>
                  <!-- You can implement edit if needed -->
                  <a href="?delete_id=<?= $rate['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this rate?')"><i class="fas fa-trash"></i> Delete</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (count($rates) === 0): ?>
              <tr><td colspan="3" class="text-center">No tax rates found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

</div>

<!-- Scripts -->
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
