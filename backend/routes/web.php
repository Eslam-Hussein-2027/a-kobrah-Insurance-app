<?php

use App\Http\Controllers\Web\AppDownloadController;
use App\Http\Controllers\Web\PaymentPageController;
use App\Http\Controllers\Web\PublicVerificationController;
use Illuminate\Support\Facades\Route;

// API-only backend. The admin dashboard (React) and mobile app (Flutter) consume /api/v1.
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api/v1'),
    'health' => url('/up'),
]));

// Browser pages for online payment (signed links only).
Route::middleware('signed')->prefix('payments')->name('payments.')->group(function () {
    Route::get('simulator/{payment}', [PaymentPageController::class, 'simulator'])->name('simulator.show');
    Route::post('simulator/{payment}', [PaymentPageController::class, 'completeSimulator'])->name('simulator.complete');
    Route::get('{payment}/result', [PaymentPageController::class, 'result'])->name('result');
});

// Public policy verification for police, government bodies and companies (no login).
Route::get('verify', [PublicVerificationController::class, 'form'])
    ->middleware('throttle:policy-verification')
    ->name('verify.form');
Route::get('verify/{policyNo}/{token}', [PublicVerificationController::class, 'qr'])
    ->where(['policyNo' => 'POL-[0-9]{4}-[0-9]{6}', 'token' => '[a-f0-9]{20}'])
    ->middleware('throttle:qr-verification')
    ->name('verify.qr');

// Local development only: give the Android test build to a phone on the same Wi-Fi (QR code).
if (app()->environment('local')) {
    Route::get('app', [AppDownloadController::class, 'show'])->name('app.download.page');
    Route::get('app/download', [AppDownloadController::class, 'download'])->name('app.download');
}
