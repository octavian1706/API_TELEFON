<?php

use App\Http\Controllers\RecordingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/recordings/upload', [RecordingController::class, 'upload']);
});
