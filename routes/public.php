<?php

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
