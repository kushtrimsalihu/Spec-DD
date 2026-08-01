<?php

namespace App\HealthChecks;

final class ProbeResult
{
    public function __construct(
        public readonly string $name,
        public readonly bool $up,
        public readonly float $durationSeconds,
    ) {
    }

    public static function up(string $name, float $durationSeconds): self
    {
        return new self($name, true, $durationSeconds);
    }

    public static function down(string $name, float $durationSeconds): self
    {
        return new self($name, false, $durationSeconds);
    }
}
