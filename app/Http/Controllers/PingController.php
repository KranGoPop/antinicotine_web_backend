<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class PingController extends Controller
{
    use ApiResponse;

    public function ping(Request $r)
    {
        return $this->ok('PING.OK', 'pong', [
            'ok' => true,
            'time' => now()->toIso8601String(),
        ]);
    }
}
