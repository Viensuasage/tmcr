# Unit Value Forecasting System

## Overview
AI-powered unit value forecasting system for the Real Property Assessment Management System. Uses LSTM + ARIMA time series analysis to predict future property unit values.

## Features
- **Historical Trend Analysis**: Visualize unit value changes over time
- **Future Predictions**: 1-5 year forecasts with confidence intervals
- **Multiple Scenarios**: Base, optimistic, and conservative projections
- **Property Type Analysis**: Separate forecasts for different property types
- **Location-based Insights**: Barangay-level unit value analysis
- **Interactive Charts**: Real-time visualization with Chart.js

## Installation

### 1. Python Environment Setup
```bash
cd property_trend_analysis
pip install -r requirements.txt
```

### 2. Database Configuration
Update `api/forecasting_api.php` with your database credentials.

### 3. Model Training
```bash
python models/unit_value_predictor.py
```

## Usage

### Access the Forecasting Dashboard
1. Login to your system as superadmin or admin
2. Navigate to "Unit Value Forecasting" in the sidebar
3. View interactive charts and predictions

### API Endpoints
- `GET /api/forecasting_api.php?action=historical_data` - Get historical data
- `GET /api/forecasting_api.php?action=current_stats` - Get current statistics
- `GET /api/forecasting_api.php?action=predictions` - Get ML predictions
- `GET /api/forecasting_api.php?action=market_analysis` - Get market analysis

## Model Architecture

### LSTM Neural Network
- **Input Layer**: 12 months of historical data
- **LSTM Layers**: 2 layers with 50 units each
- **Dropout**: 0.2 for regularization
- **Output Layer**: Single unit value prediction

### Features Used
- Historical unit values
- Property area
- Property type (encoded)
- Barangay location (encoded)
- Time series patterns

### Prediction Scenarios
- **Base Scenario**: 12% annual growth (historical average)
- **Optimistic Scenario**: 15% annual growth (top quartile)
- **Conservative Scenario**: 8% annual growth (bottom quartile)

## Performance Metrics
- **MAE (Mean Absolute Error)**: Average prediction error
- **RMSE (Root Mean Square Error)**: Standard deviation of errors
- **Confidence Interval**: 85% prediction confidence

## Data Sources
- `assessment` table: Unit values, areas, property types
- `property` table: Location data, barangay information
- `revision_history` table: Historical changes and trends

## Future Enhancements
- Real-time model retraining
- External market data integration
- Property-specific predictions
- Automated report generation
- Mobile-responsive dashboard

## Technical Support
For technical issues or questions, contact the system administrator.
