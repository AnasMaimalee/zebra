<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\YoutubeDownloadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Response;

Route::get('/download-yt/{filename}', function (Request $request, $filename) {
    // Basic security: prevent directory traversal
    if (str_contains($filename, '..') || str_contains($filename, '/')) {
        abort(403);
    }

    $path = 'public/' . $filename; // Matches storage/app/public

    if (!Storage::exists($path)) {
        abort(404, 'File not found');
    }

    // Optional: delete file after download (uncomment if you want one-time downloads)
    // Storage::delete($path);

    return Response::streamDownload(function () use ($path) {
        echo Storage::get($path);
    }, $filename, [
        'Content-Type' => Storage::mimeType($path),
    ]);
})->name('download.yt');
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
| These routes are loaded within a group which is assigned the "api" middleware.
|
*/

// Get available formats (for the frontend to list qualities)
Route::post('/youtube/formats', [YoutubeDownloadController::class, 'formats']);

// Download with specific format selected by user (new main endpoint)
Route::post('/youtube/download-format', [YoutubeDownloadController::class, 'downloadFormat']);

// Legacy / old endpoint - still works (downloads best ≤720p automatically)
Route::post('/youtube/download', [YoutubeDownloadController::class, 'download']);
