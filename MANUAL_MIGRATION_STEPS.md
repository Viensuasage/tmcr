# Manual Migration Steps - Remove Sidebar and Styles

## Overview
This guide provides step-by-step instructions to manually remove the sidebar and styles from each file and replace them with the centralized system.

## Step-by-Step Process

### Step 1: Remove the HTML Header Section
**Find and DELETE this entire section:**
```html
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
    /* ALL YOUR CUSTOM STYLES HERE */
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
```

**REPLACE with:**
```php
// Set page title for the header
$page_title = "Your Page Title";

<?php include 'includes/header.php'; ?>
```

### Step 2: Remove the Navbar Section
**Find and DELETE this section:**
```html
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
```

### Step 3: Remove the Sidebar Section
**Find and DELETE this entire section:**
```html
<aside class="main-sidebar elevation-4">
  <a href="dashboard.php" class="brand-link">
    <img src="dist/img/AdminLTELogo.png" alt="Logo" class="brand-image img-circle elevation-3">
    <span class="brand-text">TMCR & GIS</span>
  </a>
  <div class="sidebar">
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="image">
        <img src="dist/img/default.jpg" class="img-circle elevation-2" alt="User">
      </div>
      <div class="info">
        <a href="#"><?php echo htmlspecialchars($_SESSION['full_name']); ?></a>
        <span class="d-block text-success"><i class="fas fa-circle mr-1"></i> Online</span>
      </div>
    </div>
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" role="menu">
        <!-- ALL SIDEBAR MENU ITEMS -->
      </ul>
    </nav>
  </div>
</aside>
```

**REPLACE with:**
```php
<?php include 'includes/sidebar.php'; ?>
```

### Step 4: Update Content Wrapper Structure
**Find this section:**
```html
<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <h1>Your Page Title</h1>
    </div>
  </section>
  <section class="content">
    <div class="container-fluid">
      <!-- Your content here -->
    </div>
  </section>
</div>
```

**REPLACE with:**
```html
<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="main-content">
        <!-- Your content here -->
      </div>
    </div>
  </section>
</div>
```

### Step 5: Remove the Footer Section
**Find and DELETE this section:**
```html
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
<!-- Any other scripts -->
</body>
</html>
```

**REPLACE with:**
```php
<?php include 'includes/footer.php'; ?>
```

## Complete Example - Before and After

### BEFORE (Old Structure):
```php
<?php
session_start();
require 'db_connect.php';
// Your PHP logic here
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
    /* All your custom styles */
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <nav class="main-header navbar navbar-expand navbar-light">
    <!-- Navbar content -->
  </nav>

  <aside class="main-sidebar elevation-4">
    <!-- Sidebar content -->
  </aside>

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Page Title</h1>
      </div>
    </section>
    <section class="content">
      <div class="container-fluid">
        <!-- Your content -->
      </div>
    </section>
  </div>
</div>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
</body>
</html>
```

### AFTER (New Structure):
```php
<?php
session_start();
require 'db_connect.php';
// Your PHP logic here

// Set page title for the header
$page_title = "Your Page Title";
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="main-content">
        <!-- Your content -->
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
```

## Files to Migrate

Here are the common files that need migration:

### Management Files:
- `owner_management.php`
- `property_management.php`
- `assessment_management.php`
- `classification_management.php`

### Add/Edit Files:
- `add_owner.php` ✓ (Already migrated)
- `add_property.php`
- `add_assessment.php`
- `add_user.php`
- `edit_owner.php`
- `edit_property.php`
- `edit_assessment.php`
- `edit_user.php`

### Other Files:
- `user_management.php`
- `tax_rate_settings.php`
- `assessment_levels.php`
- `tax_computation.php`
- `transactions.php`
- `tmcr_management.php`
- `gis_mapping.php`
- `property_assessment_reports.php`
- `tax_computation_reports.php`
- `transaction_reports.php`

## Quick Checklist

For each file, make sure you:

- [ ] Removed the entire `<head>` section with styles
- [ ] Removed the navbar section
- [ ] Removed the sidebar section
- [ ] Added `$page_title` variable
- [ ] Added `<?php include 'includes/header.php'; ?>`
- [ ] Added `<?php include 'includes/sidebar.php'; ?>`
- [ ] Updated content wrapper structure
- [ ] Removed footer scripts
- [ ] Added `<?php include 'includes/footer.php'; ?>`
- [ ] Tested the page

## Benefits After Migration

1. **Consistent Styling**: All pages will look identical
2. **Easy Maintenance**: Changes only need to be made in one place
3. **Reduced File Size**: Each file will be much smaller
4. **Better Performance**: Faster page loads
5. **Active State Detection**: Current page automatically highlighted

## Troubleshooting

If you encounter issues:

1. **Sidebar not showing**: Check that `includes/sidebar.php` exists
2. **Styles not loading**: Check that `includes/header.php` exists
3. **JavaScript errors**: Check that `includes/footer.php` exists
4. **Page title not showing**: Make sure `$page_title` is set before including header

## Need Help?

If you need assistance with specific files, you can:
1. Use the automated migration script: `migrate_sidebar.php`
2. Follow this manual guide step by step
3. Refer to the working example: `add_owner.php` (already migrated)
4. Check the template: `template_example.php`
