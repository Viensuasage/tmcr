<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo isset($page_title) ? $page_title . ' - TMCR & GIS' : 'TMCR & GIS'; ?></title>
  
  <!-- Google Fonts -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700&display=fallback">
  
  <!-- Font Awesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  
  <!-- Ionicons -->
  <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
  
  <!-- AdminLTE CSS (includes Bootstrap 3) -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css?v=<?php echo uniqid() . '_' . time(); ?>">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="dist/css/custom.css?v=<?php echo uniqid() . '_' . time(); ?>">

  <!-- Responsive Mobile CSS -->
  <link rel="stylesheet" href="dist/css/responsive.css?v=<?php echo uniqid() . '_' . time(); ?>">

  <!-- Owner Management Override CSS - LOADS LAST -->
  <?php if (basename($_SERVER['PHP_SELF']) === 'owner_management.php'): ?>
  <link rel="stylesheet" href="dist/css/owner_management_override.css?v=<?php echo uniqid() . '_' . time(); ?>">
  <?php endif; ?>


  <!-- Disable Sidebar Scroll -->
  <script src="dist/js/disable-sidebar-scroll.js"></script>
</head>
