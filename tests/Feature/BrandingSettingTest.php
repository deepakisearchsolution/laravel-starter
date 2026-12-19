<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\BrandingSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BrandingSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_public_branding_url_is_accessible_without_login(): void
    {
        $this->getJson('/api/public/branding')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'website_logo',
                    'website_favicon',
                    'meta_favicon',
                    'app_favicon',
                ],
            ]);
    }

    public function test_admin_can_upload_and_replace_branding_images_and_public_url_reflects_updates(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $firstRes = $this->post('/api/branding', [
            'website_logo' => UploadedFile::fake()->image('logo.png', 300, 100),
            'website_favicon' => UploadedFile::fake()->image('favicon.png', 32, 32),
            'meta_favicon' => UploadedFile::fake()->image('meta.png', 64, 64),
            'app_favicon' => UploadedFile::fake()->image('app.png', 192, 192),
        ], ['Accept' => 'application/json']);

        $firstRes->assertOk()
            ->assertJsonPath('success', true);

        $record = BrandingSetting::firstOrFail();
        $oldLogo = $record->website_logo;
        $this->assertNotNull($oldLogo);
        Storage::disk('public')->assertExists($oldLogo);
        $this->assertStringContainsString($oldLogo, (string) $firstRes->json('data.website_logo'));

        // Replace only website_logo; other favicons should remain intact
        $secondRes = $this->post('/api/branding', [
            'website_logo' => UploadedFile::fake()->image('logo_v2.png', 300, 100),
        ], ['Accept' => 'application/json']);

        $secondRes->assertOk();
        $record->refresh();
        $newLogo = $record->website_logo;

        $this->assertNotSame($oldLogo, $newLogo);
        Storage::disk('public')->assertMissing($oldLogo);
        Storage::disk('public')->assertExists($newLogo);

        // Public URL (without auth token) returns the updated logo URL
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/public/branding')
            ->assertOk()
            ->assertJsonPath('data.website_logo', getMediaUrl($newLogo))
            ->assertJsonPath('data.website_favicon', getMediaUrl($record->website_favicon));
    }

    public function test_employee_cannot_update_branding_settings(): void
    {
        $employee = User::factory()->create(['type' => UserType::EMPLOYEE->value]);
        $employee->assignRole('employee');
        Sanctum::actingAs($employee);

        $this->postJson('/api/branding', [])
            ->assertForbidden();
    }
}
