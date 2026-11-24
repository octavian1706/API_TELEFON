<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\RecordingController;
use App\Models\Recording;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/login')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

Route::get('/recordings', [RecordingController::class, 'index'])
    ->middleware('auth')
    ->name('recordings.index');

Route::get('/recordings/{recording}/audio', function (Recording $recording) {
    if (! Storage::disk('local')->exists($recording->file_path)) {
        abort(404);
    }

    return Storage::disk('local')->response($recording->file_path);
})->name('recordings.audio');

Route::get('/descarca-audio/{recording}', [DownloadController::class, 'download'])
    ->name('download.audio')
    ->middleware('auth');

require __DIR__.'/settings.php';
