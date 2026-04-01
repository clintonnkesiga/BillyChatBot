<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BotWebhookController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/telegram', [BotWebhookController::class, 'telegram']);
Route::get('/webhooks/whatsapp', [BotWebhookController::class, 'whatsappVerify']);
Route::post('/webhooks/whatsapp', [BotWebhookController::class, 'whatsapp']);

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', HomeController::class)->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
