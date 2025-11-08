<?php

use App\Http\Controllers\Api\v1\FolderController;
use App\Http\Controllers\Api\v1\MediaController;
use App\Http\Controllers\Api\v1\PassportAuthController;
use App\Http\Controllers\Api\v1\TelegramBotDevController;
use App\Http\Controllers\Api\v1\TelegramBotHelperController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:api')->group(function () {


    Route::get('user', [PassportAuthController::class, 'user']);
    Route::post('user/logout', [PassportAuthController::class, 'logout']);
    Route::put('user/update', [PassportAuthController::class, 'update']);



});

Route::post('user/register', [PassportAuthController::class, 'register']);
Route::post('user/login', [PassportAuthController::class, 'login']);
Route::post('user/forgot-password', [PassportAuthController::class, 'forgotPassword']);

Route::get('folders/tree/all', [FolderController::class, 'tree'])->name('folders.tree');
Route::post('folders/update-positions', [FolderController::class, 'updatePositions'])->name('folders.update-positions');
Route::apiResource('folders',FolderController::class);

Route::post('media/{id}/restore', [MediaController::class, 'restore'])->name('media.restore');
Route::delete('media/trash/empty', [MediaController::class, 'emptyTrash'])->name('media.trash.empty');
Route::apiResource('media',MediaController::class);
