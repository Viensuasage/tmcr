#!/usr/bin/env python3
"""
Simple Python Test Script
Tests basic Python functionality and package availability
"""

print("🐍 Python Test Script")
print("=" * 40)

# Test 1: Basic Python functionality
print("✅ Python is working!")

# Test 2: Try importing packages one by one
packages_to_test = [
    'pandas',
    'numpy', 
    'sklearn',
    'tensorflow',
    'mysql.connector'
]

print("\n📦 Testing package imports:")
for package in packages_to_test:
    try:
        __import__(package)
        print(f"✅ {package} - Available")
    except ImportError as e:
        print(f"❌ {package} - Not available: {e}")

# Test 3: Check Python version and paths
import sys
print(f"\n🔍 Python Version: {sys.version}")
print(f"🔍 Python Path: {sys.executable}")
print(f"🔍 Module Search Paths:")
for path in sys.path:
    print(f"   - {path}")

print("\n🎯 Test completed!")
