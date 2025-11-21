#!/usr/bin/env python3
"""
Training Script for Unit Value Forecasting Model
Connects to MySQL database and trains the LSTM + ARIMA model
"""

import sys
import os
import pandas as pd
import numpy as np
import mysql.connector
from datetime import datetime, timedelta
import json
import pickle
from unit_value_predictor import UnitValuePredictor
import warnings
warnings.filterwarnings('ignore')

class ModelTrainer:
    def __init__(self, db_config):
        """Initialize trainer with database configuration"""
        self.db_config = db_config
        self.predictor = UnitValuePredictor()
        self.model_path = 'trained_models/'
        self.scaler_path = 'trained_models/'
        
        # Create directories if they don't exist
        os.makedirs(self.model_path, exist_ok=True)
        os.makedirs(self.scaler_path, exist_ok=True)
    
    def connect_database(self):
        """Connect to MySQL database"""
        try:
            connection = mysql.connector.connect(**self.db_config)
            print("✅ Connected to database successfully")
            return connection
        except mysql.connector.Error as e:
            print(f"❌ Database connection failed: {e}")
            return None
    
    def fetch_training_data(self, connection):
        """Fetch training data from database"""
        query = """
        SELECT 
            a.effectivity_date,
            a.unit_value,
            p.Area as area,
            a.kind as property_type,
            p.Barangay as barangay,
            a.class as classification
        FROM assessment a
        JOIN property p ON a.Property_ID = p.Property_ID
        WHERE a.unit_value > 0 
        AND a.effectivity_date IS NOT NULL
        AND p.Area IS NOT NULL
        AND p.Area > 0
        ORDER BY a.effectivity_date ASC
        """
        
        try:
            df = pd.read_sql(query, connection)
            print(f"✅ Fetched {len(df)} records from database")
            return df
        except Exception as e:
            print(f"❌ Error fetching data: {e}")
            return None
    
    def preprocess_data(self, df):
        """Preprocess the data for training"""
        print("🔄 Preprocessing data...")
        
        # Convert date column
        df['effectivity_date'] = pd.to_datetime(df['effectivity_date'])
        
        # Remove outliers (unit values > 3 standard deviations)
        mean_val = df['unit_value'].mean()
        std_val = df['unit_value'].std()
        df = df[abs(df['unit_value'] - mean_val) <= 3 * std_val]
        
        # Fill missing values
        df['area'] = df['area'].fillna(df['area'].median())
        df['property_type'] = df['property_type'].fillna('Unknown')
        df['barangay'] = df['barangay'].fillna('Unknown')
        df['classification'] = df['classification'].fillna('Unknown')
        
        # Create combined property type
        df['property_type_combined'] = df['property_type'] + '_' + df['classification']
        
        print(f"✅ Preprocessed data: {len(df)} records")
        return df
    
    def prepare_training_data(self, df):
        """Prepare data for LSTM training"""
        print("🔄 Preparing training data...")
        
        # Group by property type and barangay for better predictions
        grouped_data = []
        
        for (prop_type, barangay), group in df.groupby(['property_type_combined', 'barangay']):
            if len(group) >= 24:  # Need at least 24 months of data
                group = group.sort_values('effectivity_date')
                grouped_data.append(group)
        
        if not grouped_data:
            print("❌ Insufficient data for training")
            return None, None
        
        # Combine all groups
        combined_df = pd.concat(grouped_data, ignore_index=True)
        combined_df = combined_df.sort_values('effectivity_date')
        
        # Prepare sequences
        X, y = self.predictor.prepare_data(combined_df)
        
        print(f"✅ Prepared {len(X)} training sequences")
        return X, y
    
    def train_model(self, X, y, epochs=100):
        """Train the LSTM model"""
        print("🔄 Training LSTM model...")
        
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
        
        print(f"Training set: {len(X_train)} samples")
        print(f"Validation set: {len(X_val)} samples")
        print(f"Test set: {len(X_test)} samples")
        
        # Train model
        history = self.predictor.train_model(
            X_train, y_train, X_val, y_val, epochs=epochs
        )
        
        # Evaluate model
        results = self.predictor.evaluate_model(X_test, y_test)
        
        print("✅ Model training completed!")
        print(f"📊 Model Performance:")
        print(f"   MAE: {results['mae']:.2f}")
        print(f"   RMSE: {results['rmse']:.2f}")
        
        return history, results
    
    def save_model(self):
        """Save trained model and scaler"""
        print("🔄 Saving model...")
        
        # Save model
        model_file = os.path.join(self.model_path, 'unit_value_model.h5')
        self.predictor.model.save(model_file)
        
        # Save scaler
        scaler_file = os.path.join(self.scaler_path, 'unit_value_scaler.pkl')
        with open(scaler_file, 'wb') as f:
            pickle.dump(self.predictor.scaler, f)
        
        # Save model metadata
        metadata = {
            'training_date': datetime.now().isoformat(),
            'sequence_length': self.predictor.sequence_length,
            'features': self.predictor.features,
            'model_type': 'LSTM + ARIMA'
        }
        
        metadata_file = os.path.join(self.model_path, 'model_metadata.json')
        with open(metadata_file, 'w') as f:
            json.dump(metadata, f, indent=2)
        
        print("✅ Model saved successfully!")
        print(f"   Model: {model_file}")
        print(f"   Scaler: {scaler_file}")
        print(f"   Metadata: {metadata_file}")
    
    def generate_sample_predictions(self, X, y):
        """Generate sample predictions for testing"""
        print("🔄 Generating sample predictions...")
        
        # Use last sequence for prediction
        last_sequence = X[-1]
        current_value = y[-1]
        
        # Predict next 12 months
        predictions = self.predictor.predict_future(last_sequence, periods=12)
        
        # Calculate growth scenarios
        scenarios = self.predictor.calculate_growth_rates(predictions, current_value)
        
        print("✅ Sample predictions generated!")
        print(f"📈 Current Value: ₱{current_value:.2f}")
        print(f"📊 Next 12 months predictions:")
        
        for i in range(0, 12, 3):
            month = i + 1
            base_val = scenarios['base'][i] if i < len(scenarios['base']) else 0
            opt_val = scenarios['optimistic'][i] if i < len(scenarios['optimistic']) else 0
            cons_val = scenarios['conservative'][i] if i < len(scenarios['conservative']) else 0
            
            print(f"   Month {month:2d}: Base=₱{base_val:.0f}, "
                  f"Optimistic=₱{opt_val:.0f}, Conservative=₱{cons_val:.0f}")
        
        return scenarios

def main():
    """Main training function"""
    print("🚀 Starting Unit Value Forecasting Model Training")
    print("=" * 60)
    
    # Database configuration
    db_config = {
        'host': 'localhost',
        'user': 'root',
        'password': '',  # Add your MySQL password here
        'database': 'capstone1',
        'port': 3306
    }
    
    # Initialize trainer
    trainer = ModelTrainer(db_config)
    
    # Connect to database
    connection = trainer.connect_database()
    if not connection:
        return
    
    try:
        # Fetch training data
        df = trainer.fetch_training_data(connection)
        if df is None or len(df) == 0:
            print("❌ No training data available")
            return
        
        # Preprocess data
        df = trainer.preprocess_data(df)
        
        # Prepare training data
        X, y = trainer.prepare_training_data(df)
        if X is None:
            return
        
        # Train model
        history, results = trainer.train_model(X, y, epochs=50)
        
        # Save model
        trainer.save_model()
        
        # Generate sample predictions
        scenarios = trainer.generate_sample_predictions(X, y)
        
        print("\n" + "=" * 60)
        print("🎉 Training completed successfully!")
        print("📁 Model files saved in: property_trend_analysis/trained_models/")
        print("🔗 Use the trained model in your PHP API for predictions")
        
    except Exception as e:
        print(f"❌ Training failed: {e}")
        import traceback
        traceback.print_exc()
    
    finally:
        connection.close()
        print("🔌 Database connection closed")

if __name__ == "__main__":
    main()
