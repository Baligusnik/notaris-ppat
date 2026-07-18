<?php

use App\Http\Controllers\Public\TrackingController;
use Illuminate\Support\Facades\Route;

/**
 * Route halaman publik.
 */
Route::get('/', function () {
    return view('public.home');
})->name('public.home');

Route::get('/system-maintenance', function () {
    return view('public.emergency-maintenance');
})->name('public.emergency-maintenance');

Route::get('/tracking', [TrackingController::class, 'form'])
    ->middleware('throttle:60,1')
    ->name('public.tracking.form');

Route::post('/tracking', [TrackingController::class, 'search'])
    ->middleware('throttle:20,1')
    ->name('public.tracking.search');

Route::get('/tracking/{trackingCode}', [TrackingController::class, 'show'])
    ->middleware('throttle:40,1')
    ->name('public.tracking.show');
