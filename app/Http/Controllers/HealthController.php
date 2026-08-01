<?php

namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class HealthController extends Controller
{
    public function __construct(private readonly HealthCheckService $healthCheck)
    {
    }

    public function __invoke(): JsonResponse
    {
        $result = $this->healthCheck->check();

        $status = $result['healthy']
            ? Response::HTTP_OK
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        return response()->json($result['payload'], $status);
    }
}
