<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TicketController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

Route::middleware('api')->controller(TicketController::class)->group(function () {
    Route::get('/tickets', 'index');
    Route::get('/tickets/{ticket}', 'show');
    Route::post('/tickets', 'store');
    Route::put('/tickets/{ticket}', 'update');
    Route::patch('/tickets/{ticket}/status', 'changeStatus');
    Route::get('/tickets/open', 'getOpenTickets');
});

// טיפול בבקשות OPTIONS (CORS Preflight) ללא שינוי
Route::options('{any}', function() {
    return response()->json([], 200)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');
})->where('any', '.*');