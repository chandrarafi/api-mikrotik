<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome-new');
});

// Authentication Routes
Route::get('/login', function () {
    return view('login');
})->name('login');

// MikroTik DHCP Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');
