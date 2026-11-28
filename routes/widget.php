<?php

use Fanzly\WhatsApp\Laravel\Http\Controllers\FanzlyDashboardController;
use Illuminate\Support\Facades\Route;

// Public shortcode widget AJAX endpoints (throttled and guarded by context settings)
Route::post('/widget/send-otp', [FanzlyDashboardController::class, 'widgetSendOtp'])
    ->name('fanzly.widget.send-otp');

Route::post('/widget/verify-otp', [FanzlyDashboardController::class, 'widgetVerifyOtp'])
    ->name('fanzly.widget.verify-otp');
