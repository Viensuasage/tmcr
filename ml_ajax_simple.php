<?php
/**
 * Simple ML AJAX Endpoint - Direct to Flask
 * Bypasses all complex logic and goes directly to Flask
 */

header('Content-Type: application/json');

// Get the data
$area = $_POST['area'] ?? 100;
$property_type = $_POST['property_type'] ?? 'residential';
$property_kind = $_POST['property_kind'] ?? 'land';
$months_ahead = $_POST['months_ahead'] ?? 12;

// Call Flask directly
$url = 'http://localhost:5000/php-integration/forecast-unit-value';
$post_data = json_encode([
    'area' => $area,
    'property_type' => $property_type,
    'property_kind' => $property_kind,
    'months_ahead' => $months_ahead,
    'latitude' => null,
    'longitude' => null
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Unit-Value-Forecasting-Client');

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode([
        'success' => false,
        'error' => 'Unit Value Forecasting service unavailable'
    ]);
    exit;
}

if ($http_code !== 200) {
    echo json_encode([
        'success' => false,
        'error' => 'Unit Value Forecasting service unavailable'
    ]);
    exit;
}

$data = json_decode($response, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'error' => 'Unit Value Forecasting service unavailable'
    ]);
    exit;
}

echo json_encode($data);
exit;
?>
