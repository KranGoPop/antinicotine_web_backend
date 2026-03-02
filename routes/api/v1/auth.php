<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// login (создаёт пользователя, если не существует)
Route::post('/auth/login', [AuthController::class, 'login']);

// logout — требуем access-токен
Route::middleware(['ensure.token:access', 'auth:sanctum'])
    ->post('/auth/logout', [AuthController::class, 'logout']);

// refresh — вызывается с Bearer refresh-токеном
Route::middleware(['ensure.token:refresh', 'auth:sanctum'])
    ->post('/auth/refresh', [AuthController::class, 'refresh']);