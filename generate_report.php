<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->query("SELECT p.*, o.Fname, o.Mname, o.Lname 
                     FROM property p 
                     JOIN owner o ON p.Owner_ID = o.Owner_ID");
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Property Report</title>
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include 'navbar.php'; ?>
  <?php include 'includes/sidebar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header"><h1>Property Report</h1></section>
    <section class="content">
      <div class="card">
        <div class="card-body">
          <table class="table table-bordered table-hover">
            <thead>
              <tr>
                <th>PIN</th>
                <th>Owner</th>
                <th>Location</th>
                <th>Area</th>
                <th>Classification</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($properties as $row): ?>
              <tr>
                <td><?= $row['Property_Identification_No'] ?></td>
                <td><?= $row['Fname'] . ' ' . $row['Mname'] . ' ' . $row['Lname'] ?></td>
                <td><?= $row['location'] ?></td>
                <td><?= $row['Area'] ?> sqm</td>
                <td><?= $row['Classification'] ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <a href="export_report_pdf.php" class="btn btn-danger mt-3"><i class="fas fa-file-pdf"></i> Export PDF</a>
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
