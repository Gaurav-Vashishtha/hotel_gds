<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.login'));

Route::get('/legacy-images/{path}', function (string $path) {
    $publicUploadsDir = realpath(public_path('uploads'));
    if ($publicUploadsDir) {
        $uploadSubPath = str_contains($path, 'uploads/')
            ? substr($path, strpos($path, 'uploads/') + strlen('uploads/'))
            : $path;
        $publicCandidate = realpath($publicUploadsDir.DIRECTORY_SEPARATOR.$uploadSubPath);
        if ($publicCandidate && str_starts_with($publicCandidate, $publicUploadsDir) && is_file($publicCandidate)) {
            return response()->file($publicCandidate);
        }
    }

    $baseDir = realpath(dirname(base_path()).DIRECTORY_SEPARATOR.'images');
    $fullPath = $baseDir ? realpath($baseDir.DIRECTORY_SEPARATOR.$path) : false;
    if (!$baseDir || !$fullPath || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath);
})->where('path', '.*');

Route::prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));
