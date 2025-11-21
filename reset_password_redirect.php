<?php
/**
 * Reset Password Redirect
 * This redirects to the correct reset password page in the capstone1 folder
 */

// Get the token from the URL
$token = isset($_GET['token']) ? $_GET['token'] : '';

if (empty($token)) {
    // No token provided, redirect to login with error
    header('Location: capstone1/owner_login.php?error=invalid_token');
    exit();
}

// Redirect to the correct reset password page with the token
header('Location: capstone1/reset_password_owner.php?token=' . urlencode($token));
exit();
?>
