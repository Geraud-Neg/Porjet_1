<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WhatsAppTestController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test-whatsapp', [WhatsAppTestController::class, 'sendTestMessage']);