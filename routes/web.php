<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductShareController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Api\GoogleAuthController;

Route::redirect('/', '/admin/login');

// Google customer authentication
Route::get('/auth/google/redirect', [
    GoogleAuthController::class,
    'redirectToGoogle'
])->name('google.redirect');

Route::get('/auth/google/callback', [
    GoogleAuthController::class,
    'handleGoogleCallback'
])->name('google.callback');

Route::get('/share/products/{id}', [
    ProductShareController::class,
    'show'
])->name('products.share');

Route::get('/sitemap.xml', [
    SitemapController::class,
    'index'
])->name('sitemap');