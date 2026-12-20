<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CustomerCommunicationController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WhatsAppController;

// Customer Communications API — authenticated + active company + company.member
Route::middleware(['check.auth', 'company.active'])->prefix('customers')->group(function () {
    Route::apiResource('{customer}/communications', CustomerCommunicationController::class)->except(['show']);
});

// Sync API — authenticated + active company
Route::middleware(['check.auth', 'company.active'])->get('/sync-all', [SyncController::class, 'syncAll'])->name('api.sync.all');

// WhatsApp Business API — authenticated + active company + staff role
Route::middleware(['check.auth', 'company.active', 'role.staff'])->prefix('whatsapp')->group(function () {
    Route::post('/send', [WhatsAppController::class, 'send'])->name('api.whatsapp.send');
    Route::post('/send-template', [WhatsAppController::class, 'sendTemplate'])->name('api.whatsapp.send-template');
    Route::get('/phone-number-info', [WhatsAppController::class, 'phoneNumberInfo'])->name('api.whatsapp.phone-number-info');
    Route::get('/message-status/{messageId}', [WhatsAppController::class, 'messageStatus'])->name('api.whatsapp.message-status');
});

// WhatsApp webhook (no auth - called by Meta)
Route::prefix('whatsapp')->group(function () {
    Route::match(['GET', 'POST'], '/webhook', [WhatsAppController::class, 'webhook'])->name('api.whatsapp.webhook');
});
