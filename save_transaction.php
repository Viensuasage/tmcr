<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $owner_id = $_POST['owner_id'];
    $tax_year = $_POST['tax_year'];

    // Get tax rate for year
    $rateStmt = $pdo->prepare("SELECT tax_rate FROM tax_rates WHERE year = ? ORDER BY year DESC LIMIT 1");
    $rateStmt->execute([$tax_year]);
    $taxRate = $rateStmt->fetchColumn();

    // Get properties of the owner
    $stmt = $pdo->prepare("SELECT * FROM property WHERE Owner_ID = ?");
    $stmt->execute([$owner_id]);
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalTaxSaved = 0;
    $countSaved = 0;

    foreach ($properties as $property) {
        $property_id = $property['Property_ID'];
        $classification = strtolower(trim($property['Classification']));
        $area = (float)$property['Area'];

        // Define FMV per sqm based on classification
        $fmvPerSqm = match ($classification) {
            'residential' => 1000,
            'building' => 1500,
            'agricultural' => 800,
            'commercial/industrial' => 2000,
            default => 1000
        };

        $fmv = $fmvPerSqm * $area;

        // Get assessment level from DB
        $assessStmt = $pdo->prepare("SELECT assessment_level FROM assessment_levels 
            WHERE LOWER(property_type) = ? AND ? BETWEEN min_value AND max_value AND effectivity_year = ?
            LIMIT 1");
        $assessStmt->execute([$classification, $fmv, $tax_year]);
        $assessmentLevel = $assessStmt->fetchColumn();

        if ($assessmentLevel) {
            $assessedValue = $fmv * $assessmentLevel;
            $annualTax = $assessedValue * $taxRate;
            $totalTaxSaved += $annualTax;

            // INSERT one transaction per property
            $insertStmt = $pdo->prepare("INSERT INTO transactions (owner_id, property_id, tax_year, total_due) VALUES (?, ?, ?, ?)");
            $insertStmt->execute([$owner_id, $property_id, $tax_year, $annualTax]);

            $countSaved++;
        }
    }

    if ($countSaved > 0) {
        $_SESSION['message'] = "$countSaved transaction(s) saved. Total tax: ₱" . number_format($totalTaxSaved, 2);
    } else {
        $_SESSION['message'] = "No valid assessment levels found. Nothing was saved.";
    }

    header("Location: tax_computation.php?owner_id=$owner_id&year=$tax_year");
    exit;
}
?>
