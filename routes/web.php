<?php

use App\Http\Controllers\SolicitudController;
use Illuminate\Support\Facades\Route;

Route::get('/', [SolicitudController::class, 'index'])->name('solicitudes.index');
Route::get('/solicitudes/nueva', [SolicitudController::class, 'create'])->name('solicitudes.create');
Route::post('/solicitudes', [SolicitudController::class, 'store'])->name('solicitudes.store');
Route::get('/solicitudes/{solicitud}', [SolicitudController::class, 'show'])->name('solicitudes.show');
Route::put('/solicitudes/{solicitud}', [SolicitudController::class, 'update'])->name('solicitudes.update');
Route::post('/solicitudes/{solicitud}/responder', [SolicitudController::class, 'responder'])->name('solicitudes.responder');
