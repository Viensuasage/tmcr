# 📈 Flask Unit Value Forecasting Integration Guide

## 🎯 Overview
This integration adds Unit Value Forecasting capabilities to your existing PHP Real Property Assessment System using Flask and Python.

## 🚀 Quick Start

### 1. Start Flask Unit Value Forecasting Server
```bash
# Double-click this file to start:
start_flask_ml.bat

# Or run manually:
cd flask_app
pip install -r requirements.txt
python app.py
```

### 2. Test Integration
- **Flask Unit Value Forecasting Dashboard**: http://localhost:5000
- **PHP Integration**: http://localhost/capstone1/ml_integration.php
- **API Endpoints**: http://localhost:5000/api/

## 📁 File Structure
```
capstone1/
├── flask_app/                 # Flask Unit Value Forecasting server
│   ├── app.py                 # Main Flask application
│   ├── templates/
│   │   └── index.html         # Unit Value Forecasting dashboard
│   └── requirements.txt       # Python dependencies
├── property_trend_analysis/   # Your existing Unit Value Forecasting models
├── ml_integration.php         # PHP integration
└── start_flask_ml.bat         # Startup script
```

## 🔧 Integration Features

### 1. Unit Value Forecasting
```php
// In your PHP files:
$ml = new MLIntegration();
$forecast = $ml->getUnitValueForecast([
    'area' => 100,
    'property_type' => 'residential',
    'months_ahead' => 12,
    'latitude' => 10.5199,
    'longitude' => 122.8458
]);

if ($forecast['success']) {
    echo "Unit Value Forecast: ₱" . number_format($forecast['unit_value_forecast']) . "/sqm";
}
```

### 2. Unit Value Forecasting Dashboard
- Real-time property analysis
- Interactive maps with unit value forecasts
- Trend analysis and insights
- Unit value forecasting

### 3. API Endpoints
- `GET /api/properties` - Get properties with unit value forecasts
- `POST /api/forecast-unit-value` - Forecast unit value
- `GET /api/unit-value-trends` - Get unit value trend analysis
- `GET /api/unit-value-dashboard` - Get unit value forecasting insights

## 🎯 How to Use

### 1. Start the System
1. **Start XAMPP** (Apache + MySQL)
2. **Run Flask ML Server**: Double-click `start_flask_ml.bat`
3. **Access your system**: http://localhost/capstone1/

### 2. Test Unit Value Forecasting Integration
1. **Flask Unit Value Forecasting Dashboard**: http://localhost:5000
2. **PHP Integration Test**: http://localhost/capstone1/ml_integration.php
3. **API Test**: http://localhost:5000/api/unit-value-dashboard

### 3. Integrate with Existing Code
```php
// Add to your existing property forms:
include 'ml_integration.php';

$ml = new MLIntegration();
if ($ml->isMLServiceAvailable()) {
    $forecast = $ml->getUnitValueForecast($property_data);
    // Use unit value forecast in your form
}
```

## 🔄 Workflow

### 1. Property Registration
1. User fills property form (existing PHP)
2. Form calls Unit Value Forecasting service for forecast
3. Unit value forecast displayed to user
4. Property saved with unit value forecast

### 2. Property Analysis
1. Admin views property list
2. Unit value forecasts shown for each property
3. Trend analysis available
4. Interactive map with unit value forecast overlays

### 3. Unit Value Forecasting Insights
1. Dashboard shows unit value forecasting analytics
2. Property trends and patterns
3. Market analysis
4. Unit value forecasting data

## 🛠️ Configuration

### 1. Database Connection
Update in `flask_app/app.py`:
```python
app.config['SQLALCHEMY_DATABASE_URI'] = 'mysql://root:@localhost/capstone1'
```

### 2. Unit Value Forecasting Models
Your existing Unit Value Forecasting models in `property_trend_analysis/` are automatically integrated.

### 3. CORS Settings
Flask is configured to accept requests from your PHP system.

## 📊 Features

### ✅ Working Features
- **Unit Value Forecasting** - Real-time unit value predictions per sqm
- **Interactive Dashboard** - Unit value forecasting insights and analytics
- **Property Mapping** - GIS integration with unit value forecast overlays
- **Trend Analysis** - Unit value market trends
- **PHP Integration** - Seamless integration with existing system

### 🔮 Advanced Features (When Unit Value Forecasting Models Available)
- **LSTM Unit Value Forecasting** - Advanced time series forecasting for unit values
- **Anomaly Detection** - Fraud and error detection in unit values
- **Market Analysis** - Comprehensive unit value market insights
- **Property Clustering** - Similar property grouping based on unit values

## 🚨 Troubleshooting

### 1. Flask Server Won't Start
```bash
# Check Python installation
python --version

# Install dependencies
pip install flask flask-sqlalchemy flask-cors pandas numpy mysql-connector-python
```

### 2. Database Connection Error
- Ensure XAMPP MySQL is running
- Check database credentials in `app.py`
- Verify database name is `capstone1`

### 3. Unit Value Forecasting Models Not Working
- Check if `property_trend_analysis/` directory exists
- Ensure Python packages are installed
- Flask will use simplified unit value forecasts if models unavailable

### 4. CORS Issues
- Flask is configured to accept requests from localhost
- Check firewall settings
- Ensure Flask server is running on port 5000

## 🎉 Benefits

### 1. Enhanced Property Assessment
- **Unit Value Forecasting** for accurate assessments per sqm
- **Real-time unit value forecasts** during property registration
- **Trend analysis** for unit value market insights

### 2. Improved User Experience
- **Interactive dashboards** with unit value forecasting insights
- **Property mapping** with unit value forecast overlays
- **Automated analysis** reducing manual work

### 3. System Integration
- **Seamless PHP integration** - no system disruption
- **Gradual migration** - keep existing functionality
- **Modern Unit Value Forecasting capabilities** - future-ready system

## 🔗 URLs

- **Main System**: http://localhost/capstone1/
- **Flask Unit Value Forecasting Dashboard**: http://localhost:5000
- **PHP Integration Test**: http://localhost/capstone1/ml_integration.php
- **Unit Value Forecasting API**: http://localhost:5000/api/

## 📞 Support

If you encounter issues:
1. Check Flask server is running (port 5000)
2. Verify XAMPP is running (Apache + MySQL)
3. Check Python and Flask installation
4. Review error logs in browser console

**Your Unit Value Forecasting-powered property assessment system is ready!** 🚀✨
