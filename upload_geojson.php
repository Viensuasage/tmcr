<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["geojson"])) {
    $targetDir = "geojson/";
    $fileName = "property_data.geojson";
    $targetFile = $targetDir . basename($fileName);

    if (move_uploaded_file($_FILES["geojson"]["tmp_name"], $targetFile)) {
        $message = "GeoJSON uploaded successfully.";
    } else {
        $message = "Failed to upload GeoJSON.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Upload GeoJSON</title>
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <?php include 'navbar.php'; ?>
  <?php include 'includes/sidebar.php'; ?>

  <div class="content-wrapper">
    <section class="content-header"><h1>Upload GeoJSON Map Layer</h1></section>
    <section class="content">
      <div class="card">
        <div class="card-body">
          <?php if (isset($message)) echo "<div class='alert alert-info'>$message</div>"; ?>
          <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
              <label>Select GeoJSON File:</label>
              <input type="file" name="geojson" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Upload</button>
          </form>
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
