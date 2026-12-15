<?php

use App\Http\Controllers\Api\SolicitudApiController;
use Illuminate\Support\Facades\Route;

Route::get('/solicitudes', [SolicitudApiController::class, 'index']);
Route::post('/solicitudes', [SolicitudApiController::class, 'store'])->middleware('throttle:30,1');
