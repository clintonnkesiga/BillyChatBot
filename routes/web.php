<?php

use App\Http\Controllers\BotWebhookController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class);
Route::post('/webhooks/telegram', [BotWebhookController::class, 'telegram']);
Route::get('/webhooks/whatsapp', [BotWebhookController::class, 'whatsappVerify']);
Route::post('/webhooks/whatsapp', [BotWebhookController::class, 'whatsapp']);
