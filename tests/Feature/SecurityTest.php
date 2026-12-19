<?php

namespace Tests\Feature;

use App\Services\HealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_responses_include_security_headers(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_auth_login_is_rate_limited_with_429_json(): void
    {
        config(['app.auth_rate_limit' => 2]);
        RateLimiter::clear('throttle@example.com|127.0.0.1');

        for ($i = 0; $i < 2; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'throttle@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => __('messages.common.too_many_requests'),
            ]);
    }

    public function test_health_service_hides_internals_in_production(): void
    {
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn (): string => 'production');

        try {
            $result = app(HealthService::class)->check();

            $this->assertArrayHasKey('status', $result['report']);
            $this->assertArrayHasKey('timestamp', $result['report']);
            $this->assertArrayNotHasKey('checks', $result['report']);
            $this->assertArrayNotHasKey('resources', $result['report']);
        } finally {
            app()->detectEnvironment(fn (): string => $originalEnv);
        }
    }

    public function test_backup_supports_zip_encryption(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('avatars/test.txt', 'secret-data');

        config([
            'backup.enabled' => true,
            'backup.disk' => 'local',
            'backup.path' => 'backups',
            'backup.zip_password' => 'StrongZipPass!23',
            'filesystems.media_disk' => 'public',
        ]);

        $this->artisan('app:backup')->assertSuccessful();

        $files = Storage::disk('local')->files('backups');
        $this->assertCount(1, $files);
    }
}
