<?php

use App\HealthChecks\CacheProbe;
use App\HealthChecks\DatabaseProbe;
use App\HealthChecks\StorageProbe;

return [
    'probes' => [
        DatabaseProbe::class,
        CacheProbe::class,
        StorageProbe::class,
    ],
];
