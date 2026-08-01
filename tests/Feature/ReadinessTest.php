<?php

namespace Tests\Feature;

use App\HealthChecks\ProbeInterface;
use App\HealthChecks\ProbeRunner;
use Tests\TestCase;

class ReadinessTest extends TestCase
{
    public function test_ready_when_all_probes_pass(): void
    {
        $this->bindProbes([
            $this->probe('database', true),
            $this->probe('cache', true),
        ]);

        $response = $this->getJson('/api/health/ready');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'ready',
            'checks' => [
                'database' => ['status' => 'up'],
                'cache' => ['status' => 'up'],
            ],
        ]);
        $response->assertJsonStructure([
            'status',
            'checks' => [
                'database' => ['status', 'duration_ms'],
                'cache' => ['status', 'duration_ms'],
            ],
            'timestamp',
        ]);
    }

    public function test_unready_when_any_probe_fails(): void
    {
        $this->bindProbes([
            $this->probe('database', true),
            $this->probe('cache', false),
        ]);

        $response = $this->getJson('/api/health/ready');

        $response->assertStatus(503);
        $response->assertJson([
            'status' => 'unready',
            'checks' => [
                'database' => ['status' => 'up'],
                'cache' => ['status' => 'down'],
            ],
        ]);
    }

    public function test_failing_probe_response_never_leaks_sensitive_information(): void
    {
        $this->bindProbes([
            new class implements ProbeInterface {
                public function name(): string
                {
                    return 'database';
                }

                public function check(): bool
                {
                    throw new \RuntimeException(
                        'SQLSTATE[HY000] password=secret host=/etc/passwd DB_PASSWORD=leaked'
                    );
                }
            },
        ]);

        $body = $this->getJson('/api/health/ready')->getContent();

        foreach (['SQLSTATE', 'password', 'DB_PASSWORD', 'RuntimeException', base_path()] as $needle) {
            $this->assertStringNotContainsStringIgnoringCase(
                $needle,
                $body,
                "Response must not leak: {$needle}"
            );
        }
    }

    public function test_ready_rejects_unsupported_methods(): void
    {
        $this->postJson('/api/health/ready')->assertStatus(405);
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

    /**
     * @param  array<ProbeInterface>  $probes
     */
    private function bindProbes(array $probes): void
    {
        $this->app->instance(ProbeRunner::class, new ProbeRunner($probes));
    }
}
