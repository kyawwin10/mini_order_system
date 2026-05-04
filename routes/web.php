<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/login');
});

Route::get('/login', function () {
    return view('welcome');
})->name('frontend.login');

Route::get('/dashboard', function () {
    return view('welcome');
})->name('frontend.dashboard');
