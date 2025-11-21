<?php
/**
 * Fixed TDN Display for Owner Properties
 * This is a simplified version showing only the TDN display fix
 * Replace the TDN display section in your owner_properties.php with this code
 */

// In your owner_properties.php file, replace the TDN table cell with this:
?>

<!-- REPLACE THIS SECTION IN YOUR owner_properties.php FILE -->
<!-- Find this line in your table: -->
<!-- <td style="white-space: nowrap;"><?php echo htmlspecialchars($property['tdn'] ?? 'N/A'); ?></td> -->

<!-- And replace it with: -->
<td style="white-space: nowrap;">
    <?php 
    $tdn = $property['tdn'] ?? '';
    if (!empty($tdn) && $tdn !== 'N/A' && $tdn !== 'Not assigned') {
        // Format TDN for better display
        echo '<span class="badge badge-success">' . htmlspecialchars($tdn) . '</span>';
    } else {
        echo '<span class="text-muted">Not assigned</span>';
    }
    ?>
</td>

<!-- ALSO UPDATE THE MODAL DISPLAY -->
<!-- Find this line in your JavaScript: -->
<!-- $('#modal-tdn').text(property.tdn || 'N/A'); -->

<!-- And replace it with: -->
<script>
// In your viewProperty function, replace the TDN line with:
$('#modal-tdn').text(property.tdn || 'Not assigned');
</script>

<?php
/*
COMPLETE FIX INSTRUCTIONS:

1. Upload fix_live_server_tdns.php to your live server
2. Run it once by visiting: https://yoursite.com/fix_live_server_tdns.php
3. Upload the updated owner_properties.php file (or apply the changes above)
4. Clear browser cache (Ctrl+F5)
5. Check the owner portal

The key changes are:
- Better TDN validation in PHP display
- Enhanced JavaScript modal display
- Proper handling of empty/null TDN values
*/
?>
