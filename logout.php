<?php
require 'includes/simple_session.php';

// Set logout message before destroying session
if (isLoggedIn()) {
    $_SESSION['logout_message'] = "You have been successfully logged out.";
}

// Destroy user session using new system
destroySession();

// Redirect to login page
header("Location: login.php");
exit;
?>
