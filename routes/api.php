<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SimpleUploadController;
use App\Http\Controllers\ImageUploadController;

// Simple upload test
Route::post('/simple-upload', [SimpleUploadController::class, 'upload']);

// Main image upload for client details (without CSRF for NativePHP compatibility)
Route::post('/upload', [ImageUploadController::class, 'store']);