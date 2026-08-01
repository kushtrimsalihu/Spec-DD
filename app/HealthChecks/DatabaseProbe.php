<?php

namespace App\HealthChecks;

use Illuminate\Support\Facades\DB;
use Throwable;

class DatabaseProbe implements ProbeInterface
{
    public function name(): string
    {
        return 'database';
    }

    public function check(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
