<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['ensure.token:access', 'auth:sanctum'])->group(function () {
    Route::put('/user', [UserController::class, 'update'])->name('user.update');
    Route::put('/user/password', [UserController::class, 'updatePassword'])->name('user.update-password');
});
