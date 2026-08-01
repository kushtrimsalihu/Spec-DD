<?php

namespace Tests\Unit;

use App\HealthChecks\ProbeInterface;
use App\HealthChecks\ProbeRunner;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ProbeRunnerTest extends TestCase
{
    public function test_runs_all_probes_and_marks_them_up(): void
    {
        $runner = new ProbeRunner([
            $this->probe('a', true),
            $this->probe('b', true),
        ]);

        $results = $runner->run();

        $this->assertCount(2, $results);
        $this->assertTrue($results[0]->up);
        $this->assertTrue($results[1]->up);
        $this->assertGreaterThanOrEqual(0.0, $results[0]->durationSeconds);
    }

    public function test_isolates_probe_exceptions_and_marks_them_down(): void
    {
        $throwing = new class implements ProbeInterface {
            public function name(): string
            {
                return 'boom';
            }

            public function check(): bool
            {
                throw new RuntimeException('nope');
            }
        };

        $runner = new ProbeRunner([$throwing, $this->probe('ok', true)]);

        $results = $runner->run();

        $this->assertFalse($results[0]->up);
        $this->assertSame('boom', $results[0]->name);
        $this->assertTrue($results[1]->up);
    }

    private function probe(string $name, bool $up): ProbeInterface
    {
        return new class($name, $up) implements ProbeInterface {
            public function __construct(private string $n, private bool $u)
            {
            }

            public function name(): string
            {
                return $this->n;
            }

            public function check(): bool
            {
                return $this->u;
            }
        };
    }
}
