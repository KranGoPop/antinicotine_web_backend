<?php

use Illuminate\Support\Facades\Route;

foreach (glob(__DIR__.'/api/*', GLOB_ONLYDIR) as $dir) {
    $version = basename($dir);

    foreach (glob("$dir/*.php") as $file) {
        Route::prefix("{$version}")
            ->middleware('api')
            ->group($file);
    }
}