<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoriaController;
use App\Http\Controllers\Api\V1\ResenaController;
use App\Http\Controllers\Api\V1\ReservaController;
use App\Http\Controllers\Api\V1\ServicioController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\TourController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

// Lectura pública de catálogo y reseñas
Route::get('/categorias', [CategoriaController::class, 'index']);
Route::get('/categorias/{categoria}', [CategoriaController::class, 'show']);

Route::get('/servicios', [ServicioController::class, 'index']);
Route::get('/servicios/{servicio}', [ServicioController::class, 'show']);

Route::get('/tours', [TourController::class, 'index']);
Route::get('/tours/{tour}', [TourController::class, 'show']);

Route::get('/resenas', [ResenaController::class, 'index']);
Route::get('/resenas/{resena}', [ResenaController::class, 'show']);

// Endpoints protegidos con Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('tours', TourController::class)->only(['store', 'update', 'destroy']);
    Route::post('/tours/{id}/restore', [TourController::class, 'restore']);
    Route::post('/tours/{tour}/imagen', [TourController::class, 'uploadImage']);

    // Recurso anidado /tours/{tour}/reservas y colección /reservas
    Route::get('/tours/{tour}/reservas', [ReservaController::class, 'index']);
    Route::post('/tours/{tour}/reservas', [ReservaController::class, 'store']);
    Route::post('/reservas/{reserva}/confirmar', [ReservaController::class, 'confirmar']);
    Route::apiResource('reservas', ReservaController::class);

    Route::apiResource('resenas', ResenaController::class)->only(['store', 'update', 'destroy']);

    Route::get('/admin/stats', [StatsController::class, 'index']);
    Route::apiResource('categorias', CategoriaController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('servicios', ServicioController::class)->only(['store', 'update', 'destroy']);
});
