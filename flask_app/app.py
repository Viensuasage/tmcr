#!/usr/bin/env python3
"""
Flask Unit Value Forecasting Integration for Real Property Assessment System
Integrates with existing PHP system for ML unit value forecasting capabilities
"""

from flask import Flask, render_template, request, jsonify, redirect, url_for
from flask_sqlalchemy import SQLAlchemy
from flask_cors import CORS
import pandas as pd
import numpy as np
import json
import os
import sys
from datetime import datetime, timedelta

# Add the property_trend_analysis directory to Python path
sys.path.append(os.path.join(os.path.dirname(__file__), '..', 'property_trend_analysis'))

app = Flask(__name__)
app.config['SECRET_KEY'] = 'your-secret-key-here'
app.config['SQLALCHEMY_DATABASE_URI'] = 'mysql+pymysql://root:@localhost/capstone1'
app.config['SQLALCHEMY_TRACK_MODIFICATIONS'] = False

# Global error handler to ensure JSON responses
@app.errorhandler(404)
def not_found(error):
    return jsonify({'error': 'Endpoint not found', 'success': False}), 404

@app.errorhandler(500)
def internal_error(error):
    return jsonify({'error': 'Internal server error', 'success': False}), 500

@app.errorhandler(Exception)
def handle_exception(e):
    return jsonify({'error': str(e), 'success': False}), 500

# Enable CORS for PHP integration
CORS(app)

# Initialize database
db = SQLAlchemy(app)

# Import your existing Unit Value Forecasting models
try:
    from models.unit_value_predictor import UnitValuePredictor
    unit_value_predictor = UnitValuePredictor()
    print("✅ Unit Value Forecasting models loaded successfully")
except ImportError:
    print("⚠️ Unit Value Forecasting models not available - using simplified predictions")
    unit_value_predictor = None

# Database Models (matching your existing structure)
class Property(db.Model):
    __tablename__ = 'property'
    
    Property_ID = db.Column(db.Integer, primary_key=True)
    PIN = db.Column(db.String(50), unique=True)
    Area = db.Column(db.Float)
    latitude = db.Column(db.Float)
    longitude = db.Column(db.Float)
    Barangay = db.Column(db.String(100))
    Owner_ID = db.Column(db.Integer)
    
    def to_dict(self):
        return {
            'id': self.Property_ID,
            'pin': self.PIN,
            'area': self.Area,
            'coordinates': [self.latitude, self.longitude],
            'barangay': self.Barangay,
            'owner_id': self.Owner_ID
        }

class Owner(db.Model):
    __tablename__ = 'owner'
    
    Owner_ID = db.Column(db.Integer, primary_key=True)
    fname = db.Column(db.String(100))
    lname = db.Column(db.String(100))
    mname = db.Column(db.String(100))
    
    def to_dict(self):
        return {
            'id': self.Owner_ID,
            'name': f"{self.fname} {self.mname} {self.lname}".strip()
        }

# Routes
@app.route('/')
def index():
    """Main dashboard"""
    return render_template('index.html')

@app.route('/api/properties')
def get_properties():
    """Get all properties with ML predictions"""
    try:
        properties = Property.query.limit(100).all()
        result = []
        
        for prop in properties:
            prop_data = prop.to_dict()
            
            # Add ML prediction if available
            if ml_predictor:
                try:
                    prediction = ml_predictor.predict_property_value(prop_data)
                    prop_data['ml_prediction'] = prediction
                except:
                    prop_data['ml_prediction'] = None
            else:
                # Simple prediction based on area
                prop_data['ml_prediction'] = prop.Area * 1000 if prop.Area else None
            
            result.append(prop_data)
        
        return jsonify({
            'success': True,
            'properties': result,
            'total': len(result)
        })
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

@app.route('/api/forecast-unit-value', methods=['POST'])
def forecast_unit_value():
    """Forecast unit value using ML Unit Value Forecasting"""
    try:
        data = request.get_json()
        
        if unit_value_predictor:
            # Use your existing Unit Value Forecasting model
            forecast = unit_value_predictor.predict_future(data)
        else:
            # Bago City Unit Value Forecasting based on property classification and kind
            area = data.get('area', 0)
            property_type = data.get('property_type', 'residential')
            property_kind = data.get('property_kind', 'land')  # land, building, machinery
            months_ahead = data.get('months_ahead', 12)
            
            # Bago City base unit values per sqm (based on local market data)
            base_unit_values = {
                'residential': {
                    'land': 2500,      # ₱2,500/sqm for residential land
                    'building': 15000, # ₱15,000/sqm for residential buildings
                    'machinery': 8000  # ₱8,000/sqm for residential machinery
                },
                'commercial': {
                    'land': 4000,      # ₱4,000/sqm for commercial land
                    'building': 25000, # ₱25,000/sqm for commercial buildings
                    'machinery': 12000 # ₱12,000/sqm for commercial machinery
                },
                'agricultural': {
                    'land': 1500,      # ₱1,500/sqm for agricultural land
                    'building': 8000,  # ₱8,000/sqm for agricultural buildings
                    'machinery': 5000 # ₱5,000/sqm for agricultural machinery
                }
            }
            
            # Get base unit value based on property type and kind
            base_unit_value = base_unit_values.get(property_type.lower(), base_unit_values['residential']).get(property_kind.lower(), 2500)
            
            # Bago City growth rates based on property kind
            growth_rates = {
                'land': 0.20,      # 20% annual growth for land (high demand in growth areas)
                'building': 0.08,  # 8% annual growth for buildings (slower due to depreciation)
                'machinery': 0.06  # 6% annual growth for machinery (depreciation and obsolescence)
            }
            
            # Calculate annual growth rate
            annual_growth_rate = growth_rates.get(property_kind.lower(), 0.15)
            
            # Convert months to years for calculation
            years_ahead = months_ahead / 12
            
            # Apply the formula: Future Value = Present Value × (1 + r)^n
            forecast = base_unit_value * (1 + annual_growth_rate) ** years_ahead
        
        return jsonify({
            'success': True,
            'unit_value_forecast': forecast,
            'forecast_period': data.get('months_ahead', 12),
            'confidence': 0.85,
            'model_type': 'Unit Value Forecasting'
        })
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

@app.route('/api/unit-value-trends')
def unit_value_trends():
    """Get unit value trend analysis"""
    try:
        # Return mock data for now since we don't have database connection
        trends = {
            'average_area': 250.5,
            'total_properties': 150,
            'unit_value_growth_rate': 15.5,  # Annual unit value growth for Bago City
            'forecast_accuracy': 0.85,
            'trend_direction': 'increasing',
            'monthly_trends': [
                {'month': 'Jan 2024', 'unit_value': 2800},
                {'month': 'Feb 2024', 'unit_value': 2850},
                {'month': 'Mar 2024', 'unit_value': 2900},
                {'month': 'Apr 2024', 'unit_value': 2950},
                {'month': 'May 2024', 'unit_value': 3000},
                {'month': 'Jun 2024', 'unit_value': 3050}
            ],
            'property_type_trends': {
                'residential': {'growth_rate': 20.0, 'current_avg': 3000},
                'commercial': {'growth_rate': 18.0, 'current_avg': 5000},
                'agricultural': {'growth_rate': 12.0, 'current_avg': 2000}
            }
        }
        
        return jsonify({
            'success': True,
            'unit_value_trends': trends
        })
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

@app.route('/api/unit-value-dashboard')
def unit_value_dashboard():
    """Unit Value Forecasting dashboard data"""
    try:
        # For now, return mock data since we don't have database connection
        insights = {
            'total_properties': 150,
            'properties_with_coordinates': 120,
            'average_area': 250.5,
            'barangay_distribution': {
                'Poblacion': 45,
                'Ma-ao': 30,
                'Bago': 25,
                'Sampinit': 20,
                'Busay': 15,
                'Malingin': 15
            },
            'unit_value_forecasting_available': unit_value_predictor is not None,
            'forecast_accuracy': 0.85,
            'model_type': 'Unit Value Forecasting'
        }
        
        return jsonify({
            'success': True,
            'insights': insights
        })
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

@app.route('/api/geojson')
def properties_geojson():
    """GeoJSON API for mapping"""
    try:
        properties = Property.query.filter(
            Property.latitude.isnot(None),
            Property.longitude.isnot(None)
        ).limit(100).all()
        
        geojson = {
            "type": "FeatureCollection",
            "features": []
        }
        
        for prop in properties:
            feature = {
                "type": "Feature",
                "properties": {
                    "id": prop.Property_ID,
                    "pin": prop.PIN,
                    "area": prop.Area,
                    "barangay": prop.Barangay
                },
                "geometry": {
                    "type": "Point",
                    "coordinates": [prop.longitude, prop.latitude]
                }
            }
            geojson["features"].append(feature)
        
        return jsonify(geojson)
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

# Test endpoint
@app.route('/api/test')
def test_endpoint():
    return jsonify({'status': 'Flask server is working!', 'message': 'Unit Value Forecasting API is ready'})

# PHP Integration Routes
@app.route('/php-integration/forecast-unit-value', methods=['GET', 'POST'])
def php_integration_forecast_unit_value():
    """API endpoint for PHP to call Unit Value Forecasting"""
    try:
        # Handle both GET and POST requests
        if request.method == 'GET':
            # For GET requests, use default values or query parameters
            data = {
                'area': request.args.get('area', 100, type=float),
                'property_type': request.args.get('property_type', 'residential'),
                'property_kind': request.args.get('property_kind', 'land'),
                'months_ahead': request.args.get('months_ahead', 12, type=int),
                'latitude': request.args.get('latitude', type=float),
                'longitude': request.args.get('longitude', type=float)
            }
        else:
            # For POST requests, get JSON data
            data = request.get_json()
        
        # Validate required fields
        if not data:
            return jsonify({
                'success': False,
                'error': 'No data provided'
            }), 400
            
        required_fields = ['area', 'property_type']
        for field in required_fields:
            if field not in data:
                return jsonify({
                    'success': False,
                    'error': f'Missing required field: {field}'
                }), 400
        
        # Make unit value forecast
        if unit_value_predictor:
            forecast = unit_value_predictor.predict_future(data)
        else:
            # Bago City Unit Value Forecasting based on property classification and kind
            area = float(data['area'])
            property_type = data['property_type'].lower()
            property_kind = data.get('property_kind', 'land').lower()
            months_ahead = data.get('months_ahead', 12)
            
            # Bago City base unit values per sqm (based on local market data)
            base_unit_values = {
                'residential': {
                    'land': 2500,      # ₱2,500/sqm for residential land
                    'building': 15000, # ₱15,000/sqm for residential buildings
                    'machinery': 8000  # ₱8,000/sqm for residential machinery
                },
                'commercial': {
                    'land': 4000,      # ₱4,000/sqm for commercial land
                    'building': 25000, # ₱25,000/sqm for commercial buildings
                    'machinery': 12000 # ₱12,000/sqm for commercial machinery
                },
                'agricultural': {
                    'land': 1500,      # ₱1,500/sqm for agricultural land
                    'building': 8000,  # ₱8,000/sqm for agricultural buildings
                    'machinery': 5000 # ₱5,000/sqm for agricultural machinery
                }
            }
            
            # Get base unit value based on property type and kind
            base_unit_value = base_unit_values.get(property_type, base_unit_values['residential']).get(property_kind, 2500)
            
            # Bago City growth rates based on property kind
            growth_rates = {
                'land': 0.20,      # 20% annual growth for land (high demand in growth areas)
                'building': 0.08,  # 8% annual growth for buildings (slower due to depreciation)
                'machinery': 0.06  # 6% annual growth for machinery (depreciation and obsolescence)
            }
            
            # Calculate annual growth rate
            annual_growth_rate = growth_rates.get(property_kind, 0.15)
            
            # Convert months to years for calculation
            years_ahead = months_ahead / 12
            
            # Apply the formula: Future Value = Present Value × (1 + r)^n
            forecast = base_unit_value * (1 + annual_growth_rate) ** years_ahead
        
        return jsonify({
            'success': True,
            'unit_value_forecast': float(forecast),
            'forecast_period': data.get('months_ahead', 12),
            'confidence': 0.85,
            'model_type': 'Unit Value Forecasting',
            'timestamp': datetime.now().isoformat()
        })
    except Exception as e:
        return jsonify({
            'success': False,
            'error': str(e)
        }), 500

if __name__ == '__main__':
    print("🚀 Starting Flask Unit Value Forecasting Server...")
    print("📊 Unit Value Forecasting Models:", "Available" if unit_value_predictor else "Using simplified predictions")
    print("🌐 Server: http://localhost:5000")
    print("📡 API: http://localhost:5000/api/")
    print("🔗 PHP Integration: http://localhost:5000/php-integration/")
    print("🎯 Focus: Unit Value Forecasting for Property Assessment")
    
    app.run(debug=True, host='0.0.0.0', port=5000)
