#!/usr/bin/env python3
"""
Quick Training Script for Unit Value Forecasting Model
Simplified version for testing and development
"""

import pandas as pd
import numpy as np
from unit_value_predictor import UnitValuePredictor
import warnings
warnings.filterwarnings('ignore')

def create_sample_data():
    """Create sample data for testing"""
    print("🔄 Creating sample data...")
    
    # Generate realistic property data
    np.random.seed(42)  # For reproducible results
    
    # Sample property types and classifications
    property_types = ['Land', 'Building', 'Machinery']
    classifications = ['Residential', 'Commercial', 'Agricultural', 'Industrial']
    barangays = ['Poblacion', 'Ma-ao', 'Bago', 'Lag-asan', 'Dulao']
    
    # Generate 3 years of monthly data
    dates = pd.date_range('2021-01-01', '2023-12-31', freq='M')
    data = []
    
    for date in dates:
        for prop_type in property_types:
            for classification in classifications:
                for barangay in barangays:
                    # Base unit values by type
                    base_values = {
                        'Land': {'Residential': 1200, 'Commercial': 1800, 'Agricultural': 800, 'Industrial': 1000},
                        'Building': {'Residential': 2000, 'Commercial': 3000, 'Agricultural': 1500, 'Industrial': 2500},
                        'Machinery': {'Residential': 500, 'Commercial': 800, 'Agricultural': 600, 'Industrial': 1200}
                    }
                    
                    base_value = base_values[prop_type][classification]
                    
                    # Add growth over time (12% annually)
                    months_from_start = (date.year - 2021) * 12 + date.month - 1
                    growth_factor = 1.12 ** (months_from_start / 12)
                    
                    # Add some randomness
                    unit_value = base_value * growth_factor * np.random.uniform(0.9, 1.1)
                    area = np.random.uniform(50, 500)  # Random area
                    
                    data.append({
                        'effectivity_date': date,
                        'unit_value': round(unit_value, 2),
                        'area': round(area, 2),
                        'property_type': prop_type,
                        'classification': classification,
                        'barangay': barangay
                    })
    
    df = pd.DataFrame(data)
    print(f"✅ Created {len(df)} sample records")
    return df

def quick_train():
    """Quick training with sample data"""
    print("🚀 Quick Training for Unit Value Forecasting Model")
    print("=" * 60)
    
    # Create sample data
    df = create_sample_data()
    
    # Initialize predictor
    predictor = UnitValuePredictor()
    
    # Prepare data
    print("🔄 Preparing training data...")
    X, y = predictor.prepare_data(df)
    
    if len(X) == 0:
        print("❌ No training data available")
        return
    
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
    
    print(f"📊 Training set: {len(X_train)} samples")
    print(f"📊 Validation set: {len(X_val)} samples")
    print(f"📊 Test set: {len(X_test)} samples")
    
    # Train model
    print("🔄 Training LSTM model...")
    history = predictor.train_model(X_train, y_train, X_val, y_val, epochs=30)
    
    # Evaluate model
    results = predictor.evaluate_model(X_test, y_test)
    
    print("✅ Model training completed!")
    print(f"📈 Model Performance:")
    print(f"   MAE: {results['mae']:.2f}")
    print(f"   RMSE: {results['rmse']:.2f}")
    
    # Generate sample predictions
    print("\n🔄 Generating sample predictions...")
    last_sequence = X[-1]
    current_value = y[-1]
    
    # Predict next 12 months
    predictions = predictor.predict_future(last_sequence, periods=12)
    
    # Calculate growth scenarios
    scenarios = predictor.calculate_growth_rates(predictions, current_value)
    
    print(f"📊 Current Value: ₱{current_value:.2f}")
    print(f"📈 Next 12 months predictions:")
    
    for i in range(0, 12, 3):
        month = i + 1
        base_val = scenarios['base'][i] if i < len(scenarios['base']) else 0
        opt_val = scenarios['optimistic'][i] if i < len(scenarios['optimistic']) else 0
        cons_val = scenarios['conservative'][i] if i < len(scenarios['conservative']) else 0
        
        print(f"   Month {month:2d}: Base=₱{base_val:.0f}, "
              f"Optimistic=₱{opt_val:.0f}, Conservative=₱{cons_val:.0f}")
    
    print("\n" + "=" * 60)
    print("🎉 Quick training completed successfully!")
    print("💡 Use this model for testing the forecasting system")
    
    return predictor, scenarios

if __name__ == "__main__":
    predictor, scenarios = quick_train()
