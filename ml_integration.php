<?php
/**
 * Unit Value Forecasting Integration for Real Property Assessment System
 * Provides PHP integration with Flask Unit Value Forecasting service
 */

if (!class_exists('MLIntegration')) {
class MLIntegration {
    private $flask_url = 'http://localhost:5000';
    
    /**
     * Get unit value forecast from ML service
     */
    public function getUnitValueForecast($property_data) {
        $url = $this->flask_url . '/php-integration/forecast-unit-value';
        
        $post_data = json_encode([
            'area' => $property_data['area'],
            'property_type' => $property_data['property_type'],
            'property_kind' => $property_data['property_kind'] ?? 'land',
            'months_ahead' => $property_data['months_ahead'] ?? 12,
            'latitude' => $property_data['latitude'] ?? null,
            'longitude' => $property_data['longitude'] ?? null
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
        
        // Debug logging
        error_log("ML Forecast - URL: $url");
        error_log("ML Forecast - HTTP Code: $http_code");
        error_log("ML Forecast - cURL Error: " . ($error ?: 'None'));
        error_log("ML Forecast - Response: " . substr($response, 0, 200));
        
        if ($error) {
            error_log("ML Forecast Failed - cURL Error: " . $error);
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        if ($http_code !== 200) {
            error_log("ML Forecast Failed - HTTP Code: " . $http_code);
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("ML Forecast Failed - Invalid JSON: " . substr($response, 0, 100));
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        return $data;
    }
    
    /**
     * Get property trends from ML service
     */
    public function getPropertyTrends() {
        $url = $this->flask_url . '/api/unit-value-trends';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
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
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        if ($http_code !== 200) {
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        return $data;
    }
    
    /**
     * Get ML dashboard data
     */
    public function getMLDashboard() {
        $url = $this->flask_url . '/api/unit-value-dashboard';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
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
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        if ($http_code !== 200) {
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => 'Unit Value Forecasting service unavailable'
            ];
        }
        
        return $data;
    }
    
    /**
     * Check if ML service is available
     */
    public function isMLServiceAvailable() {
        $url = $this->flask_url . '/api/test';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'PHP-Unit-Value-Forecasting-Client');
        
        $result = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Debug logging
        error_log("ML Service Check - URL: $url");
        error_log("ML Service Check - HTTP Code: $http_code");
        error_log("ML Service Check - cURL Error: " . ($error ?: 'None'));
        error_log("ML Service Check - Response: " . substr($result, 0, 200));
        
        if ($error) {
            error_log("Unit Value Forecasting Service Check Failed - cURL Error: " . $error);
            return false;
        }
        
        if ($http_code !== 200) {
            error_log("Unit Value Forecasting Service Check Failed - HTTP Code: " . $http_code);
            return false;
        }
        
        // Check if response is valid JSON
        $data = json_decode($result, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Unit Value Forecasting Service Check Failed - Invalid JSON: " . substr($result, 0, 100));
            return false;
        }
        
        return true;
    }
}
} // End of class_exists check

// Handle AJAX requests
if (isset($_GET['action']) && $_GET['action'] === 'unit_value_forecast') {
    $ml = new MLIntegration();
    
    // Bypass service check and go directly to forecast
    $property_data = [
        'area' => $_POST['area'] ?? 100,
        'property_type' => $_POST['property_type'] ?? 'residential',
        'property_kind' => $_POST['property_kind'] ?? 'land',
        'months_ahead' => $_POST['months_ahead'] ?? 12,
        'latitude' => $_POST['latitude'] ?? null,
        'longitude' => $_POST['longitude'] ?? null
    ];
    
    $forecast = $ml->getUnitValueForecast($property_data);
    header('Content-Type: application/json');
    echo json_encode($forecast);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'check_status') {
    $ml = new MLIntegration();
    if ($ml->isMLServiceAvailable()) {
        $dashboard = $ml->getMLDashboard();
        header('Content-Type: application/json');
        echo json_encode($dashboard);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Unit Value Forecasting service unavailable'
        ]);
        exit;
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'unit_value_dashboard') {
    $ml = new MLIntegration();
    $dashboard = $ml->getMLDashboard();
    header('Content-Type: application/json');
    echo json_encode($dashboard);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'property_trends') {
    $ml = new MLIntegration();
    $trends = $ml->getPropertyTrends();
    header('Content-Type: application/json');
    echo json_encode($trends);
    exit;
}
?>