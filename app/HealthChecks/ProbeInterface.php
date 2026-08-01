<?php

namespace App\HealthChecks;

interface ProbeInterface
{
    public function name(): string;

    public function check(): bool;
}
