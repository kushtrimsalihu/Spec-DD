<?php

namespace App\HealthChecks;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

class CacheProbe implements ProbeInterface
{
    public function name(): string
    {
        return 'cache';
    }

    public function check(): bool
    {
        try {
            $key = 'health:probe:'.Str::random(8);
            $value = Str::random(16);

            Cache::put($key, $value, 5);
            $roundtrip = Cache::get($key);
            Cache::forget($key);

            return $roundtrip === $value;
        } catch (Throwable) {
            return false;
        }
    }
}
