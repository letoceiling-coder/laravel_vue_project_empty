<?php

use Illuminate\Support\Facades\Route;
use LetoceilingCoder\MediaManager\Http\Controllers\Api\FolderController;
use LetoceilingCoder\MediaManager\Http\Controllers\Api\MediaController;

Route::group([], function () {
    Route::get('folders/tree/all', [FolderController::class, 'tree'])->name('media.folders.tree');
    Route::post('folders/update-positions', [FolderController::class, 'updatePositions'])->name('media.folders.update-positions');
    Route::apiResource('folders', FolderController::class);

    Route::post('media/{id}/restore', [MediaController::class, 'restore'])->name('media.files.restore');
    Route::delete('media/trash/empty', [MediaController::class, 'emptyTrash'])->name('media.files.empty-trash');
    Route::apiResource('media', MediaController::class);
});
