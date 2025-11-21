<?php
session_start();

// Clear all owner session variables
unset($_SESSION['owner_id']);
unset($_SESSION['owner_username']);
unset($_SESSION['owner_name']);
unset($_SESSION['owner_email']);
unset($_SESSION['owner_login_time']);

// Set logout message
$_SESSION['logout_message'] = "You have been successfully logged out.";

// Redirect to owner login page
header("Location: owner_login.php");
exit;
?>
