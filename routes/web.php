<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::view('/login', 'welcome')->name('frontend.login');
Route::view('/dashboard', 'welcome')->name('frontend.dashboard');
