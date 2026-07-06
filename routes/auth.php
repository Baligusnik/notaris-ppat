<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotAccountController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

/**
 * Route autentikasi dan registrasi akun.
 */
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');

    Route::get('/register', [RegisterController::class, 'show'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->name('register.store');

    Route::post('/register/send-otp', [RegisterController::class, 'sendOtp'])
        ->middleware('throttle:5,1')
        ->name('register.send-otp');

    Route::get('/forgot-account', [ForgotAccountController::class, 'show'])
        ->name('forgot.account');

    Route::post('/forgot-account', [ForgotAccountController::class, 'store'])
        ->name('forgot.account.submit');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])
        ->name('forgot.password');

    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->name('forgot.password.submit');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'show'])
        ->name('password.reset');

    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
