<?php

namespace App\Http\Controllers;

use App\HealthChecks\ProbeResult;
use App\HealthChecks\ProbeRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ReadinessController extends Controller
{
    public function __construct(private readonly ProbeRunner $runner)
    {
    }

    public function __invoke(): JsonResponse
    {
        $results = $this->runner->run();

        $checks = [];
        $ready = true;

        foreach ($results as $result) {
            if (! $result->up) {
                $ready = false;
                $checks[$result->name] = ['status' => 'down'];
                continue;
            }

            $checks[$result->name] = [
                'status' => 'up',
                'duration_ms' => (int) round($result->durationSeconds * 1000),
            ];
        }

        $payload = [
            'status' => $ready ? 'ready' : 'unready',
            'checks' => $checks,
            'timestamp' => Carbon::now()->toIso8601String(),
        ];

        return response()->json(
            $payload,
            $ready ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }
}
