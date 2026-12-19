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

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_can_register_with_phone_and_avatar_and_receives_employee_role(): void
    {
        Storage::fake('public');

        $response = $this->post('/api/auth/register', [
            'name' => 'Aarav Sharma',
            'email' => 'aarav@example.com',
            'phone' => '9876543210',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'phone',
                        'avatar',
                        'type',
                        'type_label',
                        'status',
                        'status_label',
                        'roles',
                        'permissions',
                        'created_by',
                        'updated_by',
                        'created_at',
                        'created_at_formatted',
                        'updated_at',
                    ],
                    'token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'aarav@example.com')
            ->assertJsonPath('data.user.phone', '9876543210')
            ->assertJsonPath('data.user.type', UserType::EMPLOYEE->value)
            ->assertJsonPath('data.user.roles', ['employee'])
            ->assertJsonPath('data.token_type', 'Bearer');

        $user = User::where('email', 'aarav@example.com')->firstOrFail();
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'secret123',
            'type' => UserType::ADMIN->value,
        ]);
        $user->assignRole('admin');

        $response = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'login@example.com')
            ->assertJsonPath('data.user.type', UserType::ADMIN->value)
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_inactive_or_invalid_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret123',
            'status' => Status::INACTIVE->value,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'secret123',
        ])->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_fetch_profile_and_logout(): void
    {
        $user = User::factory()->create(['type' => UserType::SUPER_ADMIN->value]);
        $user->assignRole('super_admin');

        $token = $user->createToken('test-device')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.roles', ['super_admin']);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_unauthenticated_user_gets_json_401_on_protected_routes(): void
    {
        $this->get('/api/auth/me')
            ->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/auth/me')->assertOk();
    }
}
