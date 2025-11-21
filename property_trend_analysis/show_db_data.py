#!/usr/bin/env python3
"""Quick script to show what's in the database"""

import pymysql

try:
    conn = pymysql.connect(
        host='localhost',
        user='root',
        password='',
        database='u520834156_DBtmcr25'
    )
    
    cur = conn.cursor()
    cur.execute("SELECT year, kind, growth_rate FROM historical_growth_rates ORDER BY kind, year")
    rows = cur.fetchall()
    
    print("\n=== DATABASE DATA (Historical Growth Rates) ===\n")
    
    current_kind = None
    for row in rows:
        year, kind, rate = row
        if kind != current_kind:
            if current_kind is not None:
                print()
            print(f"{kind}:")
            current_kind = kind
        print(f"  {year}: {rate}%")
    
    print("\n=== THESE VALUES ARE USED BY ML TO PREDICT ===\n")
    
    conn.close()
except Exception as e:
    print(f"Error: {e}")

