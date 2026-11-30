<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Several API controllers catch exceptions and return $e->getMessage() to the
 * client (SQL errors, file paths, gateway answers). Server errors keep their
 * status code but carry a generic message; the detail goes to the log.
 */
class HideServerErrorDetails
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof JsonResponse || $response->getStatusCode() < 500) {
            return $response;
        }

        $data = $response->getData(true);
        if (! is_array($data) || ! isset($data['message']) || ! is_string($data['message'])) {
            return $response;
        }

        Log::error('API server error hidden from client', [
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'message' => $data['message'],
        ]);
        $data['message'] = 'Something went wrong. Please try again later.';

        return $response->setData($data);
    }
}
