<?php

use App\Http\Middleware\ApiCheck;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;



Route::get('/', function () {
    return redirect('/login');
});


// Authentication routes made by AdminLte
Auth::routes();
// Private routes
Route::middleware(ApiCheck::class)->group(function () {


    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

});
