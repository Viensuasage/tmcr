<?php
echo "Server test: " . date('Y-m-d H:i:s') . "\n";
echo "PHP Version: " . phpversion() . "\n";
echo "File exists check: " . (file_exists('owner_management.php') ? 'YES' : 'NO') . "\n";
?>
