<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckService
{
    public function check(): array
    {
        if (! $this->databaseIsReachable()) {
            return [
                'healthy' => false,
                'payload' => [
                    'status' => 'unhealthy',
                    'message' => 'Service unavailable',
                ],
            ];
        }

        return [
            'healthy' => true,
            'payload' => [
                'status' => 'healthy',
                'database' => 'connected',
                'timestamp' => Carbon::now()->toIso8601String(),
            ],
        ];
    }

    private function databaseIsReachable(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
