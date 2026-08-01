<?php

namespace App\HealthChecks;

use Throwable;

class ProbeRunner
{
    /**
     * @param  iterable<ProbeInterface>  $probes
     */
    public function __construct(private readonly iterable $probes)
    {
    }

    /**
     * @return array<int, ProbeResult>
     */
    public function run(): array
    {
        $results = [];

        foreach ($this->probes as $probe) {
            $start = microtime(true);

            try {
                $up = $probe->check();
            } catch (Throwable) {
                $up = false;
            }

            $duration = microtime(true) - $start;

            $results[] = $up
                ? ProbeResult::up($probe->name(), $duration)
                : ProbeResult::down($probe->name(), $duration);
        }

        return $results;
    }
}
