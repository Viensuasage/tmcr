# Unit Value Forecasting Model Training Guide

## 🎯 Overview
This guide explains how to train the AI/ML model for predicting future property unit values in Bago City's Real Property Assessment System.

## 📋 Prerequisites

### 1. Python Environment
```bash
# Install Python 3.8+ if not already installed
python --version

# Create virtual environment (recommended)
python -m venv venv
source venv/bin/activate  # On Windows: venv\Scripts\activate
```

### 2. Install Dependencies
```bash
cd property_trend_analysis
pip install -r requirements.txt
```

### 3. Database Setup
- Ensure MySQL is running
- Database `capstone1` is accessible
- Assessment and Property tables have data

## 🚀 Training Process

### Step 1: Configure Database Connection
Edit `train_model.py` and update the database configuration:
```python
db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': 'your_mysql_password',  # Update this
    'database': 'capstone1',
    'port': 3306
}
```

### Step 2: Run Training
```bash
cd property_trend_analysis
python train_model.py
```

### Step 3: Monitor Training Progress
The training script will show:
- ✅ Database connection status
- 📊 Data fetching progress
- 🔄 Model training progress
- 📈 Performance metrics
- 💾 Model saving status

## 📊 Training Output

### Model Performance Metrics
- **MAE (Mean Absolute Error)**: Average prediction error
- **RMSE (Root Mean Square Error)**: Standard deviation of errors
- **Target**: MAE < 100, RMSE < 150

### Generated Files
```
property_trend_analysis/trained_models/
├── unit_value_model.h5          # Trained LSTM model
├── unit_value_scaler.pkl        # Data scaler
└── model_metadata.json          # Model information
```

## 🔧 Model Architecture

### LSTM Neural Network
- **Input Layer**: 12 months of historical data
- **LSTM Layers**: 2 layers with 50 units each
- **Dropout**: 0.2 for regularization
- **Output Layer**: Single value prediction

### Features Used
- `unit_value`: Historical unit values
- `area`: Property area
- `property_type_encoded`: Property kind + classification
- `barangay_encoded`: Location encoding

## 📈 Prediction Scenarios

### Three Growth Scenarios
1. **Base Scenario**: Average historical growth (12% annually)
2. **Optimistic Scenario**: High growth (15% annually)
3. **Conservative Scenario**: Low growth (8% annually)

### Monthly Predictions
- Generates 12 months of future predictions
- Updates automatically each year
- Considers property type and location

## 🛠️ Troubleshooting

### Common Issues

#### 1. Database Connection Failed
```
❌ Database connection failed: Access denied
```
**Solution**: Check MySQL credentials in `train_model.py`

#### 2. Insufficient Data
```
❌ Insufficient data for training
```
**Solution**: Ensure you have at least 24 months of assessment data

#### 3. Memory Issues
```
❌ Out of memory during training
```
**Solution**: Reduce batch size or use smaller dataset

#### 4. Model Performance Poor
```
MAE: 500+ (too high)
```
**Solution**: 
- Add more historical data
- Increase training epochs
- Check data quality

## 🔄 Retraining Schedule

### Recommended Frequency
- **Monthly**: Retrain with new assessment data
- **Quarterly**: Full model evaluation
- **Annually**: Architecture review

### Automated Retraining
```bash
# Add to cron job for monthly retraining
0 2 1 * * cd /path/to/property_trend_analysis && python train_model.py
```

## 📊 Data Requirements

### Minimum Data Needed
- **Time Period**: At least 24 months
- **Records**: Minimum 1000 assessments
- **Property Types**: Multiple kinds and classifications
- **Locations**: Multiple barangays

### Data Quality Checks
- Unit values > 0
- Valid effectivity dates
- Non-null property areas
- Complete property classifications

## 🎯 Performance Targets

### Accuracy Goals
- **MAE**: < 100 PHP per sqm
- **RMSE**: < 150 PHP per sqm
- **Prediction Range**: ±20% of actual values

### Business Impact
- **Assessment Accuracy**: Improved property valuations
- **Revenue Planning**: Better tax collection forecasts
- **Market Intelligence**: Property value trends

## 🔗 Integration with PHP System

### API Endpoints
The trained model integrates with:
- `forecasting_api.php`: Serves predictions to frontend
- `unit_value_forecasting.php`: Displays charts and graphs

### Real-time Predictions
- Model loads automatically when API is called
- Predictions generated on-demand
- Cached for performance

## 📞 Support

### Getting Help
1. Check this README first
2. Review error messages carefully
3. Verify database connectivity
4. Ensure sufficient training data

### Performance Monitoring
- Monitor prediction accuracy monthly
- Track model performance metrics
- Update model as needed

---

**Note**: This model is designed specifically for Bago City's property assessment system. Adjust parameters based on your local market conditions and data availability.
