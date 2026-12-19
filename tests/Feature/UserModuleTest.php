<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_use_table_list_and_dropdown_endpoints(): void
    {
        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');

        User::factory()->count(3)->create(['type' => UserType::EMPLOYEE->value]);

        Sanctum::actingAs($admin);

        // 1. Page + Limit (ID-deferred lookup without Laravel paginate)
        $pageOne = $this->getJson('/api/users/list?limit=2&page=1&sort_by=id&sort_dir=asc')
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonCount(2, 'data');

        $lastId = $pageOne->json('data.1.id');
        $this->assertNotNull($lastId);

        // 2. Keyset / Seek pagination using last_id (zero OFFSET / skip)
        $this->getJson("/api/users/list?limit=2&last_id={$lastId}&sort_by=id&sort_dir=asc")
            ->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/users/list?type=employee')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/users/dropdown')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'value']],
            ]);
    }

    public function test_admin_can_create_update_with_avatar_and_delete_user(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $createRes = $this->post('/api/users', [
            'name' => 'Priya Verma',
            'email' => 'priya@example.com',
            'phone' => '9988776655',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'type' => UserType::EMPLOYEE->value,
            'avatar' => UploadedFile::fake()->image('priya.png', 150, 150),
        ], ['Accept' => 'application/json']);

        $createRes->assertCreated()
            ->assertJsonPath('data.type', UserType::EMPLOYEE->value)
            ->assertJsonPath('data.status', Status::ACTIVE->value)
            ->assertJsonPath('data.created_by', $admin->id)
            ->assertJsonPath('data.roles', ['employee']);

        $userId = $createRes->json('data.id');
        $firstAvatar = User::findOrFail($userId)->avatar;
        Storage::disk('public')->assertExists($firstAvatar);

        // Update with a new avatar — old avatar should be deleted
        $updateRes = $this->post("/api/users/{$userId}", [
            'name' => 'Priya Updated',
            'avatar' => UploadedFile::fake()->image('priya_new.png', 150, 150),
        ], ['Accept' => 'application/json']);

        $updateRes->assertOk()
            ->assertJsonPath('data.name', 'Priya Updated')
            ->assertJsonPath('data.updated_by', $admin->id);

        $secondAvatar = User::findOrFail($userId)->avatar;
        $this->assertNotSame($firstAvatar, $secondAvatar);
        Storage::disk('public')->assertMissing($firstAvatar);
        Storage::disk('public')->assertExists($secondAvatar);

        // Soft delete user — deleted_at & deleted_by should be recorded, avatar kept for restore
        $this->deleteJson("/api/users/{$userId}")
            ->assertOk();

        $this->assertSoftDeleted('users', [
            'id' => $userId,
            'deleted_by' => $admin->id,
        ]);
        Storage::disk('public')->assertExists($secondAvatar);

        // Restore soft-deleted user
        $this->postJson("/api/users/{$userId}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $userId);

        $this->assertNotSoftDeleted('users', ['id' => $userId]);
    }

    public function test_admin_can_export_users_in_xlsx_csv_xls_and_pdf(): void
    {
        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        foreach (['xlsx', 'csv', 'xls', 'pdf'] as $format) {
            $response = $this->get("/api/users/export?format={$format}");
            $response->assertOk();
            $this->assertStringContainsString(
                ".{$format}",
                (string) $response->headers->get('content-disposition')
            );
        }
    }

    public function test_employee_cannot_create_or_export_users(): void
    {
        $employee = User::factory()->create(['type' => UserType::EMPLOYEE->value]);
        $employee->assignRole('employee');
        Sanctum::actingAs($employee);

        $this->getJson('/api/users/list')->assertOk();
        $this->getJson('/api/users/dropdown')->assertOk();
        $this->getJson('/api/rbac/roles/dropdown')->assertOk();
        $this->getJson('/api/users/export?format=csv')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
    }

    public function test_missing_user_id_returns_clean_json_404(): void
    {
        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/users/99999')
            ->assertNotFound()
            ->assertJson([
                'success' => false,
                'message' => __('messages.common.not_found'),
            ]);
    }
}
