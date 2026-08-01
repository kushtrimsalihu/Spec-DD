<?php

namespace Tests\Feature;

use App\Services\HealthCheckService;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_returns_healthy_payload_when_application_and_database_are_available(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'healthy',
            'database' => 'connected',
        ]);
        $response->assertJsonStructure(['status', 'database', 'timestamp']);
    }

    public function test_returns_unhealthy_payload_when_a_dependency_fails(): void
    {
        $this->app->instance(HealthCheckService::class, new class extends HealthCheckService {
            public function check(): array
            {
                return [
                    'healthy' => false,
                    'payload' => [
                        'status' => 'unhealthy',
                        'message' => 'Service unavailable',
                    ],
                ];
            }
        });

        $response = $this->getJson('/api/health');

        $response->assertStatus(500);
        $response->assertExactJson([
            'status' => 'unhealthy',
            'message' => 'Service unavailable',
        ]);
    }

    public function test_unhealthy_response_never_leaks_sensitive_information(): void
    {
        $this->app->instance(HealthCheckService::class, new class extends HealthCheckService {
            public function check(): array
            {
                return [
                    'healthy' => false,
                    'payload' => [
                        'status' => 'unhealthy',
                        'message' => 'Service unavailable',
                    ],
                ];
            }
        });

        $body = $this->getJson('/api/health')->getContent();

        $forbidden = [
            'password',
            'DB_PASSWORD',
            'DB_HOST',
            'DB_USERNAME',
            'SQLSTATE',
            'PDOException',
            'Stack trace',
            base_path(),
            'APP_KEY',
        ];

        foreach ($forbidden as $needle) {
            $this->assertStringNotContainsStringIgnoringCase(
                $needle,
                $body,
                "Response body must not contain sensitive token: {$needle}"
            );
        }
    }

    public function test_rejects_unsupported_http_methods(): void
    {
        $response = $this->postJson('/api/health');

        $response->assertStatus(405);
    }
}
