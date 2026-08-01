<?php

namespace App\HealthChecks;

use Illuminate\Support\Facades\Storage;
use Throwable;

class StorageProbe implements ProbeInterface
{
    public function name(): string
    {
        return 'storage';
    }

    public function check(): bool
    {
        try {
            $disk = Storage::disk(config('filesystems.default'));
            $path = 'health/'.uniqid('probe_', true).'.txt';

            $disk->put($path, 'ok');
            $ok = $disk->get($path) === 'ok';
            $disk->delete($path);

            return $ok;
        } catch (Throwable) {
            return false;
        }
    }
}
