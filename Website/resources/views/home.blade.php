<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Prediksi Pendapatan Museum</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        body{
            font-family:'Poppins',sans-serif;
            background:#f8fafc;
            color:#1e293b;
        }

        .hero{
            padding:70px 0 50px;
        }

        .hero h1{
            font-weight:700;
        }

        .hero p{
            color:#64748b;
            max-width:650px;
            margin:auto;
        }

        .section-title{
            font-weight:600;
            margin-bottom:25px;
        }

        .card{
            border:none;
            border-radius:16px;
            box-shadow:0 8px 20px rgba(0,0,0,.05);
        }

        .card-header{
            background:white;
            border:none;
            font-weight:600;
            padding:20px 25px 0;
        }

        .card-body{
            padding:25px;
        }

        .form-label{
            font-weight:500;
        }

        .btn-primary{
            border-radius:10px;
            padding:12px;
            font-weight:600;
        }

        .result-card{
            display:none;
        }

        .stat-card{
            text-align:center;
            padding:25px;
        }

        .stat-card h3{
            font-size:16px;
            font-weight:700;
            color:#2563EB;
            line-height:1.3;
            word-break:break-word;
        }

        .chart-card img{
            width:100%;
            border-radius:12px;
        }

        footer{
            margin-top:70px;
            padding:30px 0;
            text-align:center;
            color:#64748b;
            font-size:14px;
        }

        .locale-value{
            font-weight:600;
            color:#0d6efd;
        }
    </style>

</head>

<body>

<div class="container">

    <section class="hero text-center">

        <h1>Prediksi Pendapatan Museum</h1>

        <p class="mt-3">
            Sistem prediksi pendapatan museum menggunakan algoritma
            <strong>Random Forest Regression</strong>.
        </p>

    </section>

    <div class="row g-4 align-items-start">

        <!-- FORM -->

        <div class="col-lg-5">

            <div class="card">

                <div class="card-header">

                    <i class="bi bi-cpu me-2"></i>

                    Form Prediksi

                </div>

                <div class="card-body">

                    <form action="{{ route('predict') }}" method="POST">

                        @csrf

                                                <div class="mb-3">
                            <label class="form-label">Museum Type</label>

                            <select name="museum_type" class="form-select" required>
                                <option value="">-- Pilih Museum Type --</option>

                                @foreach($museumTypes as $museum)
                                    <option value="{{ $museum }}"
                                        {{ old('museum_type') == $museum ? 'selected' : '' }}>
                                        {{ $museum }}
                                    </option>
                                @endforeach

                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tax Period</label>

                            <select name="tax_period" class="form-select" required>

                                <option value="">-- Pilih Tax Period --</option>

                                @foreach($taxPeriods as $period)

                                    <option value="{{ $period }}"
                                        {{ old('tax_period') == $period ? 'selected' : '' }}>
                                        {{ $period }}
                                    </option>

                                @endforeach

                            </select>
                        </div>

                        <div class="mb-4">

                            <label class="form-label">
                                Locale Code :
                                <span class="locale-value" id="localeText">
                                    City
                                </span>
                            </label>

                            <input
                                type="range"
                                class="form-range"
                                min="1"
                                max="4"
                                step="1"
                                value="{{ old('locale_code',1) }}"
                                name="locale_code"
                                id="localeRange">

                            <div class="d-flex justify-content-between small text-muted">
                                <span>City</span>
                                <span>Suburb</span>
                                <span>Town</span>
                                <span>Rural</span>
                            </div>

                        </div>

                        <button
                            class="btn btn-primary w-100"
                            id="predictBtn">

                            <i class="bi bi-magic"></i>

                            Prediksi Pendapatan

                        </button>

                    </form>

                    @if(session('error'))

                        <div class="alert alert-danger mt-4 mb-0">

                            {{ session('error') }}

                        </div>

                    @endif

                </div>

            </div>

        </div>

        <!-- HASIL -->

        <div class="col-lg-7">

            @if(isset($prediction['prediction']))

            <div class="card mb-4">

                <div class="card-header">

                    <i class="bi bi-graph-up-arrow me-2"></i>

                    Hasil Prediksi

                </div>

                <div class="card-body text-center">

                    <div class="display-5 fw-bold text-primary mb-3">

                        Rp {{ number_format($prediction['prediction'],0,',','.') }}

                    </div>

                    <hr>

                    <div class="row text-start">

                        <div class="col-md-4 mb-3">

                            <strong>Museum Type</strong>

                            <p class="mb-0">

                                {{ $prediction['museum_type'] }}

                            </p>

                        </div>

                        <div class="col-md-4 mb-3">

                            <strong>Locale</strong>

                            <p class="mb-0">

                                @php
                                    $locale = match((int)$prediction['locale_code']){
                                        1 => 'City',
                                        2 => 'Suburb',
                                        3 => 'Town',
                                        4 => 'Rural',
                                        default => '-'
                                    };
                                @endphp

                                {{ $locale }}

                            </p>

                        </div>

                        <div class="col-md-4 mb-3">

                            <strong>Tax Period</strong>

                            <p class="mb-0">

                                {{ $prediction['tax_period'] }}

                            </p>

                        </div>

                    </div>

                </div>

            </div>

            @endif

                        <div class="card mb-4">

                <div class="card-header">
                    <i class="bi bi-bar-chart-fill me-2"></i>
                    Statistik Model
                </div>

                <div class="card-body">

                    <div class="row g-3">

                        <div class="col-md-6 col-xl-3">

                            <div class="card stat-card">

                                <small class="text-muted">Jumlah Data</small>

                                <h3>{{ $dashboard['jumlah_data'] ?? '-' }}</h3>

                            </div>

                        </div>

                        <div class="col-md-6 col-xl-3">

                            <div class="card stat-card">

                                <small class="text-muted">MAE</small>

                                <h3>{{ $dashboard['mae'] ?? '-' }}</h3>

                            </div>

                        </div>

                        <div class="col-md-6 col-xl-3">

                            <div class="card stat-card">

                                <small class="text-muted">RMSE</small>

                                <h3>{{ $dashboard['rmse'] ?? '-' }}</h3>

                            </div>

                        </div>

                        <div class="col-md-6 col-xl-3">

                            <div class="card stat-card">

                                <small class="text-muted">R² Score</small>

                                <h3>{{ $dashboard['r2'] ?? '-' }}</h3>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="row mt-4">

        <div class="col-lg-6 mb-4">

            <div class="card chart-card">

                <div class="card-header">

                    <i class="bi bi-graph-up me-2"></i>

                    Actual vs Prediction

                </div>

                <div class="card-body text-center">

                    @if(isset($dashboard['chart_actual_prediction']))

                        <img
                            src="data:image/png;base64,{{ $dashboard['chart_actual_prediction'] }}"
                            alt="Actual vs Prediction">

                    @endif

                </div>

            </div>

        </div>

        <div class="col-lg-6 mb-4">

            <div class="card chart-card">

                <div class="card-header">

                    <i class="bi bi-pie-chart me-2"></i>

                    Feature Importance

                </div>

                <div class="card-body text-center">

                    @if(isset($dashboard['chart_feature_importance']))

                        <img
                            src="data:image/png;base64,{{ $dashboard['chart_feature_importance'] }}"
                            alt="Feature Importance">

                    @endif

                </div>

            </div>

        </div>

    </div>

</div>

<footer>

    <div class="container">

        <strong>Museum Revenue Prediction</strong>

        <br>

        Random Forest Regression

        <br>

        <small>

            Laravel • Flask • Python • MySQL

        </small>

        <br><br>

        © {{ date('Y') }}

    </div>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const localeRange = document.getElementById('localeRange');
const localeText = document.getElementById('localeText');

function updateLocale(){

    switch(localeRange.value){

        case "1":
            localeText.innerHTML="City";
            break;

        case "2":
            localeText.innerHTML="Suburb";
            break;

        case "3":
            localeText.innerHTML="Town";
            break;

        case "4":
            localeText.innerHTML="Rural";
            break;
    }

}

updateLocale();

localeRange.addEventListener('input',updateLocale);

document.querySelector('form').addEventListener('submit',function(){

    const btn=document.getElementById('predictBtn');

    btn.disabled=true;

    btn.innerHTML=`
        <span class="spinner-border spinner-border-sm me-2"></span>
        Memproses...
    `;

});

</script>

</body>
</html>
