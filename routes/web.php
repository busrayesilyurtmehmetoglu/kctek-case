<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Log Viewer Web Interface (Admin only)
Route::get('/logs', function () {
    return view('logs.index');
})->middleware(['auth:web', 'permission:logs.view'])->name('logs.index');
