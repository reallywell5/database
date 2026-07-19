from flask import Flask, jsonify, request
from flask_cors import CORS

import mysql.connector
import pandas as pd
import numpy as np
import joblib

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt

import io
import base64

# ==========================================
# FLASK
# ==========================================

app = Flask(__name__)
CORS(app)

# ==========================================
# LOAD MODEL
# ==========================================

model = joblib.load("museum_model.pkl")
mapping = joblib.load("museum_mapping.pkl")
feature_columns = joblib.load("feature_columns.pkl")
metrics = joblib.load("metrics.pkl")

# ==========================================
# DATABASE
# ==========================================

def koneksi():
    return mysql.connector.connect(
        host="localhost",
        user="root",
        password="",
        database="kaggle"
    )

# ==========================================
# AMBIL DATA MYSQL
# ==========================================

def ambil_data():

    conn = koneksi()

    query = """
    SELECT
        m.id_museum,
        jm.nama_jenis,

        l.lintang,
        l.bujur,

        l.kode_lokasi_NCES,
        l.kode_kabupaten_FIPS,
        l.kode_negara_bagian,
        l.kode_wilayah_AAM,

        lb.pemberi_kerja_id,

        p.periode_pajak,
        p.penghasilan,
        p.pendapatan

    FROM pajak p

    LEFT JOIN museum m
        ON p.id_museum = m.id_museum

    LEFT JOIN jenis_museum jm
        ON m.id_jenis_museum = jm.id_jenis_museum

    LEFT JOIN lokasi l
        ON m.id_lokasi = l.id_lokasi

    LEFT JOIN lembaga lb
        ON m.id_lembaga = lb.id_lembaga
    """

    df = pd.read_sql(query, conn)

    conn.close()

    return df

# ==========================================
# HOME
# ==========================================

@app.route("/")
def home():
    return jsonify({
        "message": "Museum Revenue Prediction API"
    })


@app.route("/api/predict", methods=["POST"])
def predict():

    data = request.get_json()

    if not data:
        return jsonify({
            "success": False,
            "message": "Body JSON tidak ditemukan."
        }), 400

    museum_type = data.get("museum_type")
    locale_code = data.get("locale_code")
    tax_period = data.get("tax_period")

    if museum_type is None or locale_code is None or tax_period is None:
        return jsonify({
            "success": False,
            "message": "Semua input wajib diisi."
        }), 400

    museum_code = mapping.get(museum_type)

    if museum_code is None:
        return jsonify({
            "success": False,
            "message": "Museum Type tidak valid."
        }), 400

    input_df = pd.DataFrame([{
        "Museum Type": museum_code,
        "Locale Code (NCES)": int(locale_code),
        "Tax Period": int(tax_period)
    }])

    prediction = model.predict(input_df)[0]

    return jsonify({
        "success": True,
        "museum_type": museum_type,
        "locale_code": locale_code,
        "tax_period": tax_period,
        "prediction": round(float(prediction), 2)
    })

# ==========================================
# MUSEUM TYPES
# ==========================================

@app.route("/api/museum-types")
def museum_types():

    conn = koneksi()
    cursor = conn.cursor()

    cursor.execute("""
        SELECT DISTINCT nama_jenis
        FROM jenis_museum
        ORDER BY nama_jenis
    """)

    data = [row[0] for row in cursor.fetchall()]

    cursor.close()
    conn.close()

    return jsonify(data)


# ==========================================
# TAX PERIODS
# ==========================================

@app.route("/api/tax-periods")
def tax_periods():

    conn = koneksi()
    cursor = conn.cursor()

    cursor.execute("""
        SELECT DISTINCT periode_pajak
        FROM pajak
        ORDER BY periode_pajak
    """)

    data = [row[0] for row in cursor.fetchall()]

    cursor.close()
    conn.close()

    return jsonify(data)


# ==========================================
# LOCALE CODE
# ==========================================

@app.route("/api/locale-codes")
def locale_codes():

    return jsonify([
        {
            "value": 1,
            "label": "City",
            "description": "Perkotaan"
        },
        {
            "value": 2,
            "label": "Suburb",
            "description": "Pinggiran Kota"
        },
        {
            "value": 3,
            "label": "Town",
            "description": "Kota Kecil"
        },
        {
            "value": 4,
            "label": "Rural",
            "description": "Pedesaan"
        }
    ])

# ==========================================
# DASHBOARD API
# ==========================================

@app.route("/api/dashboard")
def dashboard():

    df = ambil_data()

    df = df.rename(columns={
        "nama_jenis": "Museum Type",
        "kode_lokasi_NCES": "Locale Code (NCES)",
        "periode_pajak": "Tax Period",
        "penghasilan": "Income",
        "pendapatan": "Revenue"
    })

    # Encode Museum Type menggunakan mapping
    df["Museum Type"] = (
        df["Museum Type"]
        .map(mapping)
        .fillna(-1)
        .astype(int)
    )

    # Bersihkan data
    import numpy as np

    df = df.replace(r'^\s*$', np.nan, regex=True)

    numeric_columns = [
    "Locale Code (NCES)",
    "Tax Period",
    "Revenue"
]

    for col in numeric_columns:
        df[col] = pd.to_numeric(df[col], errors="coerce")

    df = df.dropna()

    # Ambil fitur
    X = df[feature_columns]

    # Prediksi
    prediction = model.predict(X)

    # ====================================================
    # GRAFIK 1
    # Actual vs Prediction
    # ====================================================

    plt.figure(figsize=(6,5))

    plt.scatter(
        df["Revenue"],
        prediction,
        alpha=0.6
    )

    plt.plot(
        [df["Revenue"].min(), df["Revenue"].max()],
        [df["Revenue"].min(), df["Revenue"].max()],
        color="red",
        linestyle="--"
    )

    plt.xlabel("Actual Revenue")
    plt.ylabel("Predicted Revenue")
    plt.title("Actual vs Prediction")

    buffer1 = io.BytesIO()

    plt.tight_layout()

    plt.savefig(buffer1, format="png")

    buffer1.seek(0)

    chart_actual = base64.b64encode(
        buffer1.read()
    ).decode("utf-8")

    plt.close()

    # ====================================================
    # GRAFIK 2
    # Feature Importance
    # ====================================================

    plt.figure(figsize=(8,5))

    plt.bar(
        feature_columns,
        model.feature_importances_
    )

    plt.xticks(rotation=45)

    plt.ylabel("Importance")

    plt.title("Feature Importance")

    buffer2 = io.BytesIO()

    plt.tight_layout()

    plt.savefig(buffer2, format="png")

    buffer2.seek(0)

    chart_importance = base64.b64encode(
        buffer2.read()
    ).decode("utf-8")

    plt.close()

    # ====================================================
    # RESPONSE
    # ====================================================

    return jsonify({

        "jumlah_data": int(len(df)),

        "prediction": prediction.tolist(),

        "mae": metrics["MAE"],

        "rmse": metrics["RMSE"],

        "r2": metrics["R2"],

        "chart_actual_prediction": chart_actual,

        "chart_feature_importance": chart_importance

    })

# ==========================================
# RUN
# ==========================================

if __name__ == "__main__":
    app.run(debug=True)