#!/usr/bin/env python3
"""
Simple ML Test - Works with basic packages
Tests machine learning functionality with available packages
"""

import pandas as pd
import numpy as np
from datetime import datetime, timedelta
import json

print("🤖 Simple Machine Learning Test")
print("=" * 50)

# Test 1: Basic data manipulation
print("✅ Testing pandas and numpy...")

# Create sample property data
data = {
    'date': pd.date_range('2020-01-01', periods=100, freq='ME'),
    'unit_value': np.random.normal(1000, 200, 100).cumsum() + 800,
    'area': np.random.normal(150, 50, 100),
    'property_type': np.random.choice(['Residential', 'Commercial', 'Agricultural'], 100),
    'barangay': np.random.choice(['Poblacion', 'Ma-ao', 'Bago'], 100)
}

df = pd.DataFrame(data)
print(f"✅ Created sample dataset with {len(df)} records")

# Test 2: Basic analysis
print("\n📊 Basic Analysis:")
print(f"   Average unit value: ₱{df['unit_value'].mean():.2f}")
print(f"   Property types: {df['property_type'].value_counts().to_dict()}")
print(f"   Date range: {df['date'].min()} to {df['date'].max()}")

# Test 3: Simple trend analysis
print("\n📈 Trend Analysis:")
df['month'] = df['date'].dt.month
monthly_avg = df.groupby('month')['unit_value'].mean()
print("   Monthly averages:")
for month, avg in monthly_avg.items():
    print(f"   Month {month:2d}: ₱{avg:.2f}")

# Test 4: Simple prediction (linear trend)
print("\n🔮 Simple Prediction:")
recent_values = df['unit_value'].tail(12).values
if len(recent_values) >= 2:
    # Simple linear trend
    trend = (recent_values[-1] - recent_values[0]) / len(recent_values)
    next_month_prediction = recent_values[-1] + trend
    
    print(f"   Recent trend: ₱{trend:.2f} per month")
    print(f"   Next month prediction: ₱{next_month_prediction:.2f}")

# Test 5: Property type analysis
print("\n🏠 Property Type Analysis:")
for prop_type in df['property_type'].unique():
    type_data = df[df['property_type'] == prop_type]
    avg_value = type_data['unit_value'].mean()
    count = len(type_data)
    print(f"   {prop_type}: {count} properties, avg ₱{avg_value:.2f}")

print("\n🎉 Simple ML test completed successfully!")
print("✅ Your machine learning environment is working!")
print("📁 You can now run more advanced ML models!")

# Save results
results = {
    'total_properties': len(df),
    'average_unit_value': float(df['unit_value'].mean()),
    'property_types': df['property_type'].value_counts().to_dict(),
    'date_range': {
        'start': df['date'].min().isoformat(),
        'end': df['date'].max().isoformat()
    },
    'test_completed': True
}

with open('ml_test_results.json', 'w') as f:
    json.dump(results, f, indent=2)

print(f"\n💾 Results saved to: ml_test_results.json")
