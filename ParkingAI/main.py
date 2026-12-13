
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from datetime import datetime
import pandas as pd
import joblib

app = FastAPI(title="Smart Parking AI API")

# Load trained model
model_package = joblib.load("smartparking.pkl")

model = model_package["model"]
feature_columns = model_package["feature_columns"]
parking_slots = model_package["parking_slots"]


class ReservationInput(BaseModel):
    slot: str
    submitted_at: datetime


@app.get("/")
def home():
    return {"message": "Smart Parking AI API is running"}


@app.post("/predict")
def predict(data: ReservationInput):

    if data.slot not in parking_slots:
        raise HTTPException(status_code=400, detail="Invalid parking slot")

    input_data = pd.DataFrame([{
        "slot": data.slot,
        "submission_hour": data.submitted_at.hour,
        "submission_day": data.submitted_at.weekday(),
        "submission_month": data.submitted_at.month
    }])

    input_data = pd.get_dummies(input_data, columns=["slot"])

    input_data = input_data.reindex(
        columns=feature_columns,
        fill_value=0
    )

    prediction = int(model.predict(input_data)[0])

    probabilities = model.predict_proba(input_data)[0]
    class_probabilities = dict(zip(model.classes_, probabilities))

    confidence = float(class_probabilities[prediction]) * 100

    return {
        "slot": data.slot,
        "predicted_status": "Approved" if prediction == 1 else "Cancelled",
        "confidence": round(confidence, 2)
    }
