<?php

use Fanzly\WhatsApp\Laravel\Http\Controllers\FanzlyDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FanzlyDashboardController::class, 'index'])
    ->name('fanzly.dashboard');

Route::get('/settings', static fn () => redirect()->route('fanzly.dashboard'))
    ->name('fanzly.settings.alias');

Route::get('/locale/{locale}', [FanzlyDashboardController::class, 'setLocale'])
    ->name('fanzly.locale');

Route::post('/settings', [FanzlyDashboardController::class, 'saveSettings'])
    ->name('fanzly.settings.save');

Route::post('/check-connection', [FanzlyDashboardController::class, 'checkConnection'])
    ->name('fanzly.connection.check');

Route::post('/check-whatsapp', [FanzlyDashboardController::class, 'checkWhatsAppNumber'])
    ->name('fanzly.whatsapp.check');

Route::post('/otp/send', [FanzlyDashboardController::class, 'sendOtp'])
    ->name('fanzly.otp.send');

Route::post('/otp/verify', [FanzlyDashboardController::class, 'verifyOtp'])
    ->name('fanzly.otp.verify');

Route::get('/otp/status/{messageId}', [FanzlyDashboardController::class, 'checkOtpStatus'])
    ->name('fanzly.otp.status');

Route::post('/whatsapp/send', [FanzlyDashboardController::class, 'sendWhatsApp'])
    ->name('fanzly.whatsapp.send');

Route::get('/whatsapp/status/{messageId}', [FanzlyDashboardController::class, 'checkWhatsAppStatus'])
    ->name('fanzly.whatsapp.status');

Route::post('/campaigns/launch', [FanzlyDashboardController::class, 'launchCampaign'])
    ->name('fanzly.campaigns.launch');

Route::get('/campaigns/{id}', [FanzlyDashboardController::class, 'campaignDetails'])
    ->name('fanzly.campaigns.show');

Route::get('/logs', [FanzlyDashboardController::class, 'logs'])
    ->name('fanzly.logs');
