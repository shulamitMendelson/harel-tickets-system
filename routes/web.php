<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/tickets', function () {
   // שליפת כל הכרטיסים מהטבלה 'tickets' באמצעות Query Builder
    $tickets = DB::table('tickets')->get();

    // החזרת הנתונים כ-JSON עם כותרות (Headers) המאשרות CORS
    return response()->json($tickets)
        ->header('Access-Control-Allow-Origin', 'http://localhost:5173')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
});

