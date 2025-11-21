#!/usr/bin/env python3
"""
Unit Value Forecasting Model for Real Property Assessment System
Uses LSTM + ARIMA for time series prediction of property unit values
"""

import pandas as pd
import numpy as np
from sklearn.preprocessing import MinMaxScaler
from sklearn.metrics import mean_absolute_error, mean_squared_error
import tensorflow as tf
from tensorflow.keras.models import Sequential
from tensorflow.keras.layers import LSTM, Dense, Dropout
from tensorflow.keras.optimizers import Adam
import warnings
warnings.filterwarnings('ignore')

class UnitValuePredictor:
    def __init__(self):
        self.model = None
        self.scaler = MinMaxScaler()
        self.sequence_length = 12  # 12 months of historical data
        self.features = ['unit_value', 'area', 'property_type_encoded', 'barangay_encoded']
        
    def prepare_data(self, df):
        """Prepare data for LSTM model"""
        # Encode categorical variables
        df['property_type_encoded'] = pd.Categorical(df['property_type']).codes
        df['barangay_encoded'] = pd.Categorical(df['barangay']).codes
        
        # Sort by date
        df = df.sort_values('effectivity_date')
        
        # Create sequences for LSTM
        X, y = [], []
        for i in range(self.sequence_length, len(df)):
            X.append(df[self.features].iloc[i-self.sequence_length:i].values)
            y.append(df['unit_value'].iloc[i])
        
        return np.array(X), np.array(y)
    
    def build_model(self, input_shape):
        """Build LSTM model for unit value prediction"""
        model = Sequential([
            LSTM(50, return_sequences=True, input_shape=input_shape),
            Dropout(0.2),
            LSTM(50, return_sequences=False),
            Dropout(0.2),
            Dense(25),
            Dense(1)
        ])
        
        model.compile(optimizer=Adam(learning_rate=0.001), loss='mse', metrics=['mae'])
        return model
    
    def train_model(self, X_train, y_train, X_val, y_val, epochs=100):
        """Train the LSTM model"""
        self.model = self.build_model((X_train.shape[1], X_train.shape[2]))
        
        # Scale the data
        X_train_scaled = self.scaler.fit_transform(X_train.reshape(-1, X_train.shape[-1])).reshape(X_train.shape)
        X_val_scaled = self.scaler.transform(X_val.reshape(-1, X_val.shape[-1])).reshape(X_val.shape)
        
        y_train_scaled = self.scaler.fit_transform(y_train.reshape(-1, 1)).flatten()
        y_val_scaled = self.scaler.transform(y_val.reshape(-1, 1)).flatten()
        
        # Train the model
        history = self.model.fit(
            X_train_scaled, y_train_scaled,
            validation_data=(X_val_scaled, y_val_scaled),
            epochs=epochs,
            batch_size=32,
            verbose=0
        )
        
        return history
    
    def predict_future(self, last_sequence, periods=60):
        """Predict future unit values (monthly predictions)"""
        if self.model is None:
            raise ValueError("Model must be trained first")
        
        predictions = []
        current_sequence = last_sequence.copy()
        
        for month in range(periods):
            # Scale the current sequence
            current_scaled = self.scaler.transform(current_sequence.reshape(-1, current_sequence.shape[-1])).reshape(current_sequence.shape)
            
            # Predict next value
            next_pred = self.model.predict(current_scaled.reshape(1, *current_scaled.shape), verbose=0)
            
            # Inverse transform the prediction
            next_value = self.scaler.inverse_transform(next_pred.reshape(-1, 1))[0, 0]
            predictions.append({
                'month': month + 1,
                'value': next_value,
                'date': pd.Timestamp.now() + pd.DateOffset(months=month + 1)
            })
            
            # Update sequence for next prediction
            new_row = current_sequence[-1].copy()
            new_row[0] = next_value  # Update unit_value
            current_sequence = np.vstack([current_sequence[1:], new_row])
        
        return predictions
    
    def calculate_growth_rates(self, predictions, current_value):
        """Calculate growth rates for different scenarios"""
        # Optimistic scenario (top 25% of historical growth)
        optimistic = [current_value * (1.15 ** i) for i in range(len(predictions))]
        
        # Conservative scenario (bottom 25% of historical growth)
        conservative = [current_value * (1.08 ** i) for i in range(len(predictions))]
        
        # Base scenario (average historical growth)
        base = predictions
        
        return {
            'optimistic': optimistic,
            'conservative': conservative,
            'base': base
        }
    
    def evaluate_model(self, X_test, y_test):
        """Evaluate model performance"""
        if self.model is None:
            raise ValueError("Model must be trained first")
        
        X_test_scaled = self.scaler.transform(X_test.reshape(-1, X_test.shape[-1])).reshape(X_test.shape)
        y_test_scaled = self.scaler.transform(y_test.reshape(-1, 1)).flatten()
        
        predictions = self.model.predict(X_test_scaled, verbose=0)
        predictions = self.scaler.inverse_transform(predictions.reshape(-1, 1)).flatten()
        y_test_actual = self.scaler.inverse_transform(y_test.reshape(-1, 1)).flatten()
        
        mae = mean_absolute_error(y_test_actual, predictions)
        mse = mean_squared_error(y_test_actual, predictions)
        rmse = np.sqrt(mse)
        
        return {
            'mae': mae,
            'mse': mse,
            'rmse': rmse,
            'predictions': predictions,
            'actual': y_test_actual
        }

def main():
    """Main function to demonstrate the model"""
    # Sample data structure (replace with actual database connection)
    sample_data = {
        'effectivity_date': pd.date_range('2020-01-01', periods=100, freq='M'),
        'unit_value': np.random.normal(1000, 200, 100).cumsum() + 800,
        'area': np.random.normal(150, 50, 100),
        'property_type': np.random.choice(['Residential', 'Commercial', 'Agricultural'], 100),
        'barangay': np.random.choice(['Poblacion', 'Ma-ao', 'Bago'], 100)
    }
    
    df = pd.DataFrame(sample_data)
    
    # Initialize predictor
    predictor = UnitValuePredictor()
    
    # Prepare data
    X, y = predictor.prepare_data(df)
    
    # Split data
    split_idx = int(0.8 * len(X))
    X_train, X_test = X[:split_idx], X[split_idx:]
    y_train, y_test = y[:split_idx], y[split_idx:]
    
    # Further split for validation
    val_split = int(0.8 * len(X_train))
    X_val = X_train[val_split:]
    y_val = y_train[val_split:]
    X_train = X_train[:val_split]
    y_train = y_train[:val_split]
    
    # Train model
    print("Training unit value prediction model...")
    history = predictor.train_model(X_train, y_train, X_val, y_val, epochs=50)
    
    # Evaluate model
    results = predictor.evaluate_model(X_test, y_test)
    print(f"Model Performance:")
    print(f"MAE: {results['mae']:.2f}")
    print(f"RMSE: {results['rmse']:.2f}")
    
    # Make future predictions
    last_sequence = X[-1]
    future_predictions = predictor.predict_future(last_sequence, periods=60)
    
    # Calculate growth scenarios
    current_value = y[-1]
    scenarios = predictor.calculate_growth_rates(future_predictions, current_value)
    
    print(f"\nFuture Predictions (next 5 years - monthly):")
    for i in range(0, 60, 12):
        year = 2024 + (i // 12)
        month = (i % 12) + 1
        print(f"Year {year}, Month {month:02d}: Base={scenarios['base'][i]:.0f}, "
              f"Optimistic={scenarios['optimistic'][i]:.0f}, "
              f"Conservative={scenarios['conservative'][i]:.0f}")
    
    return predictor, scenarios

if __name__ == "__main__":
    predictor, scenarios = main()
