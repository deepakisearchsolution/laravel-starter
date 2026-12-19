<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->getJson('/')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => __('messages.common.api_running'),
            ]);
    }

    public function test_health_endpoint_returns_monitoring_and_query_metrics(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'healthy')
            ->assertJsonPath('data.checks.database.status', 'ok')
            ->assertJsonPath('data.checks.cache.status', 'ok')
            ->assertJsonPath('data.checks.storage.status', 'ok')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'status',
                    'timestamp',
                    'app' => ['name', 'env', 'debug', 'laravel_version', 'php_version', 'timezone'],
                    'checks' => [
                        'database' => ['status', 'driver', 'database', 'latency_ms', 'query_count', 'queries'],
                        'cache' => ['status', 'driver', 'latency_ms'],
                        'storage' => ['status', 'disk', 'latency_ms'],
                    ],
                    'resources' => [
                        'execution_time_ms',
                        'memory' => ['current_mb', 'peak_mb', 'limit'],
                        'disk' => ['free_gb', 'total_gb', 'used_percent'],
                        'cpu_load_avg',
                    ],
                ],
            ]);
    }

    public function test_api_requires_valid_x_api_key_header(): void
    {
        $this->withoutHeader('X-API-KEY')
            ->getJson('/api/health')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => __('messages.auth.invalid_api_key'),
            ]);

        $this->withHeader('X-API-KEY', 'wrong-key')
            ->getJson('/api/health')
            ->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'message' => __('messages.auth.invalid_api_key'),
            ]);

        // Query parameter works when api_key_allow_query is enabled
        config(['app.api_key_allow_query' => true]);
        $this->withoutHeader('X-API-KEY')
            ->getJson('/api/health?api_key=test-api-key')
            ->assertOk();

        // Query parameter is rejected when api_key_allow_query is disabled
        config(['app.api_key_allow_query' => false]);
        $this->withoutHeader('X-API-KEY')
            ->getJson('/api/health?api_key=test-api-key')
            ->assertUnauthorized();

        // Check is skipped when api_key_required is disabled
        config(['app.api_key_required' => false]);
        $this->withoutHeader('X-API-KEY')
            ->getJson('/api/health')
            ->assertOk();
    }
}
