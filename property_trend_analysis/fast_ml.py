import pandas as pd
import numpy as np

print("🤖 Fast ML - Working!")
data = {'value': np.random.normal(1000, 200, 50)}
df = pd.DataFrame(data)
print(f"✅ Created {len(df)} records")
print(f"📊 Average: ₱{df['value'].mean():.2f}")
print("🎉 ML working perfectly!")
