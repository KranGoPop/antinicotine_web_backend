<?php

namespace App\Http\Responses;

trait ApiResponse
{
    protected function ok(string $code = 'OK', string $message = 'Success', array $data = [], int $http = 200): \Illuminate\Http\JsonResponse
    {
        $rid = request()->header('X-Request-Id') ?? (string) \Illuminate\Support\Str::ulid();
        return response()
            ->json(['code'=>$code,'message'=>$message,'data'=>(object)$data,'request_id'=>$rid], $http)
            ->header('X-Request-Id', $rid);
    }

    protected function fail(string $code, string $message, int $http = 400, array $errors = []): \Illuminate\Http\JsonResponse
    {
        $rid = request()->header('X-Request-Id') ?? (string) \Illuminate\Support\Str::ulid();
        return response()
            ->json(['code'=>$code,'message'=>$message,'errors'=>$errors ?: (object)[], 'request_id'=>$rid], $http)
            ->header('X-Request-Id', $rid);
    }
}

