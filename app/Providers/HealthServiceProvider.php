<?php

namespace App\Providers;

use App\HealthChecks\ProbeInterface;
use App\HealthChecks\ProbeRunner;
use Illuminate\Support\ServiceProvider;

class HealthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProbeRunner::class, function ($app) {
            $probes = array_map(
                fn (string $class): ProbeInterface => $app->make($class),
                (array) config('health.probes', []),
            );

            return new ProbeRunner($probes);
        });
    }
}
