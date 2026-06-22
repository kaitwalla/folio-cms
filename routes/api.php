<?php

use App\Http\Controllers\Api\ContentEntryController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

Route::post('/media', [MediaController::class, 'store'])->middleware('auth:sanctum');
Route::get('/{type}', [ContentEntryController::class, 'index']);
Route::get('/{type}/{uuid}', [ContentEntryController::class, 'show']);
