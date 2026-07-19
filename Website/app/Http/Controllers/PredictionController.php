<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PredictionController extends Controller
{
    public function index()
    {
        $museumTypes = Http::get('http://127.0.0.1:5000/api/museum-types')->json();

        $taxPeriods = Http::get('http://127.0.0.1:5000/api/tax-periods')->json();

        $dashboard = Http::get('http://127.0.0.1:5000/api/dashboard')->json();


        return view('home', compact(
            'museumTypes',
            'taxPeriods',
            'dashboard'
        ));
    }

    public function predict(Request $request)
    {
        // validasi ...

        $prediction = Http::post(
            'http://127.0.0.1:5000/api/predict',
            [
                'museum_type' => $request->museum_type,
                'locale_code' => $request->locale_code,
                'tax_period' => $request->tax_period,
            ]
        )->json();

        $museumTypes = Http::get('http://127.0.0.1:5000/api/museum-types')->json();

        $taxPeriods = Http::get('http://127.0.0.1:5000/api/tax-periods')->json();

        $dashboard = Http::get('http://127.0.0.1:5000/api/dashboard')->json();

        return view('home', compact(
            'museumTypes',
            'taxPeriods',
            'dashboard',
            'prediction'
        ));
    }
}
