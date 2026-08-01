<?php

namespace Tests\Feature;

use App\HealthChecks\ProbeInterface;
use App\HealthChecks\ProbeRunner;
use Tests\TestCase;

class MetricsTest extends TestCase
{
    public function test_exposes_prometheus_text_format(): void
    {
        $this->app->instance(ProbeRunner::class, new ProbeRunner([
            $this->probe('database', true),
            $this->probe('cache', false),
        ]));

        $response = $this->get('/api/metrics');

        $response->assertStatus(200);
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));

        $body = $response->getContent();

        $this->assertStringContainsString('# TYPE app_up gauge', $body);
        $this->assertStringContainsString("\napp_up 1", $body);
        $this->assertStringContainsString('# TYPE app_probe_up gauge', $body);
        $this->assertStringContainsString('app_probe_up{probe="database"} 1', $body);
        $this->assertStringContainsString('app_probe_up{probe="cache"} 0', $body);
        $this->assertStringContainsString('# TYPE app_probe_duration_seconds gauge', $body);
        $this->assertMatchesRegularExpression(
            '/app_probe_duration_seconds\{probe="database"\} \d+\.\d+/',
            $body
        );
    }

    public function test_metrics_rejects_unsupported_methods(): void
    {
        $this->postJson('/api/metrics')->assertStatus(405);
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
