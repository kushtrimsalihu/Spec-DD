<?php

namespace Tests\Feature;

use Tests\TestCase;

class LivenessTest extends TestCase
{
    public function test_liveness_always_returns_alive(): void
    {
        $response = $this->getJson('/api/health/live');

        $response->assertStatus(200);
        $response->assertJson(['status' => 'alive']);
        $response->assertJsonStructure(['status', 'timestamp']);
    }

    public function test_liveness_rejects_unsupported_methods(): void
    {
        $this->postJson('/api/health/live')->assertStatus(405);
    }
}
