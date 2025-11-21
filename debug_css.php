<?php
// Simple test to check if CSS files are loading
echo "<!DOCTYPE html><html><head>";
echo "<link rel='stylesheet' href='dist/css/owner_management_override.css?v=" . time() . "'>";
echo "</head><body>";
echo "<div style='background: red; color: white; padding: 20px; margin: 20px;'>CSS TEST</div>";
echo "<script>console.log('CSS file should be loaded');</script>";
echo "</body></html>";
?>
