# Sidebar Migration Guide

## Overview
This guide explains how to migrate your existing PHP files to use the new centralized sidebar system. The new system eliminates code duplication and ensures consistent styling across all modules.

## New File Structure

### Created Files:
- `includes/sidebar.php` - Centralized sidebar with all modules
- `includes/sidebar-styles.css` - Centralized sidebar styling
- `includes/header.php` - Common header with CSS and meta tags
- `includes/footer.php` - Common footer with JavaScript files
- `template_example.php` - Example template showing how to use the system

## How to Migrate Existing Files

### Step 1: Replace the HTML Header
**Before:**
```php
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
    /* All your custom styles here */
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
```

**After:**
```php
<?php
// Set page title for the header
$page_title = "Your Page Title";
?>

<?php include 'includes/header.php'; ?>
```

### Step 2: Replace the Sidebar
**Before:**
```php
<aside class="main-sidebar elevation-4">
  <a href="dashboard.php" class="brand-link">
    <img src="dist/img/AdminLTELogo.png" alt="Logo" class="brand-image img-circle elevation-3">
    <span class="brand-text">TMCR & GIS</span>
  </a>
  <div class="sidebar">
    <!-- All your sidebar content -->
  </div>
</aside>
```

**After:**
```php
<?php include 'includes/sidebar.php'; ?>
```

### Step 3: Replace the Footer
**Before:**
```php
  </div>
  <!-- ./wrapper -->
  <script src="plugins/jquery/jquery.min.js"></script>
  <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="dist/js/adminlte.min.js"></script>
  <!-- Your custom scripts -->
</body>
</html>
```

**After:**
```php
<?php include 'includes/footer.php'; ?>
```

## Complete Example

Here's how a migrated file should look:

```php
<?php
session_start();
require 'db_connect.php';

// Your authentication and logic here
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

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
        <!-- Your page content goes here -->
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
```

## Sidebar Modules

The centralized sidebar includes all the modules you specified:

### MANAGEMENT
- Owner Management
- Property Management
- Assessment Management
- Classification

### TAX TRANSACTION
- Assessment Levels
- Compute Tax
- Transactions

### GIS & TMCR
- TMCR Management
- GIS Mapping & Synchronization

### REPORTS & ANALYTICS
- Property Assessment Reports
- Tax Computation Reports
- Transaction Reports

### ADMINISTRATION
- User Management
- Log out

## Active State Detection

The sidebar automatically detects which page is currently active and highlights the corresponding menu item. This is done by comparing the current page filename with the menu links.

## Benefits of the New System

1. **Consistency**: All pages will have identical sidebar styling and structure
2. **Maintainability**: Changes to the sidebar only need to be made in one place
3. **Performance**: Reduced code duplication and faster page loads
4. **Scalability**: Easy to add new modules or modify existing ones
5. **Active States**: Automatic highlighting of current page

## Customization

### Adding New Modules
To add a new module, edit `includes/sidebar.php` and add a new menu item:

```php
<li class="nav-item">
  <a href="new_module.php" class="nav-link <?php echo ($current_page == 'new_module.php') ? 'active' : ''; ?>">
    <i class="nav-icon fas fa-icon-name"></i>
    <p>New Module</p>
  </a>
</li>
```

### Modifying Styles
To modify sidebar styles, edit `includes/sidebar-styles.css`. All sidebar-related styles are centralized in this file.

### Page-Specific Styles
If you need page-specific styles, you can add them after including the header:

```php
<?php include 'includes/header.php'; ?>

<style>
  /* Your page-specific styles here */
</style>
```

## Migration Checklist

For each file you want to migrate:

- [ ] Replace the HTML header with `<?php include 'includes/header.php'; ?>`
- [ ] Set the `$page_title` variable before including the header
- [ ] Replace the sidebar HTML with `<?php include 'includes/sidebar.php'; ?>`
- [ ] Replace the footer HTML with `<?php include 'includes/footer.php'; ?>`
- [ ] Remove any duplicate CSS that's now in the centralized files
- [ ] Test the page to ensure everything works correctly

## Troubleshooting

### Common Issues:

1. **Sidebar not showing**: Make sure the `includes/` directory exists and the file paths are correct
2. **Styles not loading**: Check that `includes/sidebar-styles.css` is being included in the header
3. **Active state not working**: Verify that the page filename matches exactly with the menu link
4. **JavaScript errors**: Ensure all required JavaScript files are included in the footer

### File Permissions:
Make sure the `includes/` directory and its files have proper read permissions for your web server.

## Support

If you encounter any issues during migration, refer to the `template_example.php` file for a working example of how the system should be implemented.
