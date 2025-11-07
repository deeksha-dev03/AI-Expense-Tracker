import sys
import json
import numpy as np
import pandas as pd
from sklearn.linear_model import LinearRegression

def predict_next_month(expense_data):
    df = pd.DataFrame(expense_data)
    
    # Ensure required columns exist
    if 'month' not in df.columns or 'amount' not in df.columns:
        print(json.dumps({"error": "Invalid data format"}))
        sys.exit(1)

    df['month'] = pd.to_datetime(df['month'], format='%Y-%m')
    df['month_num'] = df['month'].dt.month  # Convert month to numerical format
    
    # Train model
    X = df[['month_num']]
    y = df['amount']
    model = LinearRegression()
    model.fit(X, y)
    
    next_month = [[df['month_num'].max() + 1]]
    predicted_expense = model.predict(next_month)[0]

    response = {
        "predicted_expense": round(predicted_expense, 2)
    }
    print(json.dumps(response))  # Output JSON for PHP to read

if __name__ == "__main__":
    input_data = json.loads(sys.stdin.read())  # Read data from PHP
    predict_next_month(input_data)
