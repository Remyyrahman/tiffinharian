<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/orders', [HomeController::class, 'store'])->middleware('throttle:3,1')->name('orders.store');
