<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PingController;

// публичный ping, но с троттлингом 'ping'
Route::middleware('throttle:ping')->get('/ping', [PingController::class, 'ping']);