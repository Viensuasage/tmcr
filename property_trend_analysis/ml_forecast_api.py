#!/usr/bin/env python3
"""
ML Forecasting API for Property Unit Value Growth Rates
Reads from historical_growth_rates table and uses ML to predict future rates
Called from PHP via shell_exec or exec
"""

import sys
import json
import pandas as pd
import numpy as np
from datetime import datetime

# Try to import ML libraries, fall back to basic calculations if not available
try:
    from statsmodels.tsa.arima.model import ARIMA
    HAS_STATSMODELS = True
except ImportError:
    HAS_STATSMODELS = False

try:
    import pymysql
    HAS_PYMYSQL = True
except ImportError:
    HAS_PYMYSQL = False

def connect_database():
    """Connect to MySQL database"""
    try:
        if not HAS_PYMYSQL:
            return None
        
        # Try different database configurations
        configs = [
            {
                'host': 'localhost',
                'user': 'root',
                'password': '',
                'database': 'u520834156_DBtmcr25'
            },
            {
                'host': 'localhost',
                'user': 'root',
                'password': '',
                'database': 'capstone1'
            },
            {
                'host': 'localhost',
                'user': 'u520834156_uTMCR2025',
                'password': 'IdF=qd>3h',
                'database': 'u520834156_DBtmcr25'
            }
        ]
        
        # Try each configuration
        for config in configs:
            try:
                connection = pymysql.connect(
                    host=config['host'],
                    user=config['user'],
                    password=config['password'],
                    database=config['database'],
                    charset='utf8mb4',
                    cursorclass=pymysql.cursors.DictCursor,
                    connect_timeout=5
                )
                # Test the connection by checking if table exists
                cursor = connection.cursor()
                cursor.execute("SHOW TABLES LIKE 'historical_growth_rates'")
                if cursor.fetchone():
                    return connection
                else:
                    connection.close()
            except:
                continue
        
        return None
    except Exception as e:
        return None

def get_historical_data(connection):
    """Get historical growth rates from database"""
    try:
        cursor = connection.cursor()
        sql = """
            SELECT year, kind, growth_rate
            FROM historical_growth_rates
            WHERE growth_rate IS NOT NULL
            ORDER BY kind, year ASC
        """
        cursor.execute(sql)
        results = cursor.fetchall()
        
        # Organize by kind and year
        historical_data = {}
        for row in results:
            kind = row['kind'].strip().capitalize()
            year = int(row['year'])
            rate = float(row['growth_rate'])
            
            if kind not in historical_data:
                historical_data[kind] = {}
            historical_data[kind][year] = rate
        
        return historical_data
    except Exception as e:
        return {}

def predict_arima(data_array):
    """Predict using ARIMA model"""
    if not HAS_STATSMODELS or len(data_array) < 3:
        return None
    
    try:
        # Try different ARIMA orders
        best_prediction = None
        best_aic = float('inf')
        
        orders = [(1, 1, 1), (2, 1, 1), (1, 1, 0), (0, 1, 1)]
        
        for order in orders:
            try:
                model = ARIMA(data_array, order=order)
                fitted = model.fit()
                if fitted.aic < best_aic:
                    best_aic = fitted.aic
                    forecast = fitted.forecast(steps=1)
                    best_prediction = float(forecast[0])
            except:
                continue
        
        return best_prediction
    except:
        return None

def predict_weighted_average(data_array):
    """Calculate weighted moving average prediction"""
    if len(data_array) < 2:
        return np.mean(data_array) if len(data_array) > 0 else 5.0
    
    # Recent years get more weight
    n = len(data_array)
    weights = np.exp(np.linspace(-0.5, 0, n))  # Exponential weighting
    weights = weights / weights.sum()
    
    return np.average(data_array, weights=weights)

def predict_trend_momentum(data_array):
    """Predict using trend and momentum"""
    if len(data_array) < 2:
        return np.mean(data_array) if len(data_array) > 0 else 5.0
    
    # Recent trend (last 3 years)
    recent_avg = np.mean(data_array[-3:]) if len(data_array) >= 3 else np.mean(data_array)
    overall_avg = np.mean(data_array)
    
    # Momentum
    changes = np.diff(data_array)
    momentum = np.mean(changes[-2:]) if len(changes) >= 2 else changes[-1] if len(changes) > 0 else 0
    
    # Volatility
    volatility = np.std(data_array)
    deceleration = 1 - (volatility / 100) * 0.1  # Slight deceleration
    deceleration = max(0.95, min(0.99, deceleration))
    
    # Base prediction
    base_pred = 0.6 * recent_avg + 0.4 * overall_avg + 0.2 * momentum
    
    return base_pred * deceleration

def calculate_forecast_rates(historical_data, kind, forecast_years):
    """Calculate forecast rates for a property kind"""
    if kind not in historical_data:
        return {}
    
    yearly_data = historical_data[kind]
    years = sorted(yearly_data.keys())
    values = [yearly_data[y] for y in years]
    
    if len(values) < 2:
        # Not enough data, use default
        avg = np.mean(values) if len(values) > 0 else 5.0
        return {year: round(avg, 2) for year in forecast_years}
    
    # Convert to numpy array
    data_array = np.array(values)
    
    # Try ARIMA first
    arima_pred = predict_arima(data_array)
    
    # Calculate other predictions
    weighted_pred = predict_weighted_average(data_array)
    trend_pred = predict_trend_momentum(data_array)
    
    # Ensemble prediction (weighted average of methods)
    if arima_pred is not None:
        base_prediction = 0.5 * arima_pred + 0.3 * weighted_pred + 0.2 * trend_pred
    else:
        base_prediction = 0.6 * weighted_pred + 0.4 * trend_pred
    
    # Generate forecasts for multiple years with deceleration
    volatility = np.std(data_array)
    deceleration_factor = max(0.95, min(0.99, 1 - (volatility / 100) * 0.05))
    
    forecast_rates = {}
    running_rate = base_prediction
    
    for year in forecast_years:
        forecast_rates[year] = round(running_rate, 2)
        running_rate = running_rate * deceleration_factor
    
    return forecast_rates

def main():
    """Main function - returns JSON output"""
    try:
        # Connect to database
        connection = connect_database()
        if not connection:
            # Fallback: return error
            result = {
                'success': False,
                'error': 'Database connection failed. Install pymysql: pip install pymysql',
                'forecast_rates': {}
            }
            print(json.dumps(result))
            return
        
        # Get historical data
        historical_data = get_historical_data(connection)
        connection.close()
        
        if not historical_data:
            result = {
                'success': False,
                'error': 'No historical data found in historical_growth_rates table',
                'forecast_rates': {}
            }
            print(json.dumps(result))
            return
        
        # Get property kinds from command line or use defaults
        kinds = sys.argv[1:] if len(sys.argv) > 1 else ['Land', 'Building', 'Machinery']
        forecast_years = [2025, 2026, 2027, 2028, 2029, 2030]
        
        # Calculate forecasts for each kind
        forecast_rates = {}
        for kind in kinds:
            normalized_kind = kind.capitalize()
            if normalized_kind in historical_data:
                forecast_rates[normalized_kind] = calculate_forecast_rates(
                    historical_data, normalized_kind, forecast_years
                )
        
        # Return JSON result
        result = {
            'success': True,
            'forecast_rates': forecast_rates,
            'historical_data_years': {kind: sorted(data.keys()) for kind, data in historical_data.items()}
        }
        
        print(json.dumps(result))
        
    except Exception as e:
        result = {
            'success': False,
            'error': str(e),
            'forecast_rates': {}
        }
        print(json.dumps(result))

if __name__ == '__main__':
    main()

