<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\AuthController;

use App\Http\Controllers\Api\ProfileController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile/update', [ProfileController::class, 'update']);
});

Route::post('/reserver', [ReservationController::class, 'store'])->middleware('auth:sanctum');
Route::get('/reservations', [ReservationController::class, 'index'])->middleware('auth:sanctum');
Route::patch('/reservations/{id}/status', [ReservationController::class, 'updateStatus'])->middleware('auth:sanctum');
Route::post('/whatsapp/reply', [WhatsAppWebhookController::class, 'handleReply']);

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Artisan Routes
Route::get('/artisans', [App\Http\Controllers\Api\ArtisanController::class, 'index']);
