<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\LoginHistory;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoginHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_login_and_logout_record_detailed_login_history(): void
    {
        $user = User::factory()->create([
            'email' => 'history@example.com',
            'password' => 'secret123',
            'type' => UserType::EMPLOYEE->value,
        ]);
        $user->assignRole('employee');

        $loginResponse = $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0',
            'CF-IPCountry' => 'IN',
            'X-City' => 'Kolkata',
        ])->postJson('/api/auth/login', [
            'email' => 'history@example.com',
            'password' => 'secret123',
            'device_name' => 'Office Laptop',
        ]);

        $loginResponse->assertOk();
        $token = $loginResponse->json('data.token');

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'email' => 'history@example.com',
            'login_status' => LoginHistory::STATUS_SUCCESS,
            'device_name' => 'Office Laptop',
            'device_type' => 'desktop',
            'browser' => 'Chrome',
            'platform' => 'Windows',
            'country' => 'IN',
            'city' => 'Kolkata',
            'location' => 'Kolkata, IN',
        ]);

        // Authenticated user can fetch their own login history
        $this->withToken($token)
            ->getJson('/api/login-histories/my')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.login_status', LoginHistory::STATUS_SUCCESS);

        // Logout updates logged_out_at and status
        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $history = LoginHistory::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(LoginHistory::STATUS_LOGGED_OUT, $history->login_status);
        $this->assertNotNull($history->logged_out_at);
    }

    public function test_failed_login_records_failure_reason(): void
    {
        $user = User::factory()->create([
            'email' => 'fail@example.com',
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'fail@example.com',
            'password' => 'wrong-pass',
        ])->assertUnauthorized();

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'email' => 'fail@example.com',
            'login_status' => LoginHistory::STATUS_FAILED,
            'failure_reason' => 'invalid_credentials',
        ]);
    }

    public function test_admin_can_list_export_and_delete_login_histories_while_employee_is_forbidden(): void
    {
        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');

        $employee = User::factory()->create(['type' => UserType::EMPLOYEE->value]);
        $employee->assignRole('employee');

        LoginHistory::create([
            LoginHistory::USER_ID => $employee->id,
            LoginHistory::EMAIL => $employee->email,
            LoginHistory::LOGIN_STATUS => LoginHistory::STATUS_SUCCESS,
            LoginHistory::IP_ADDRESS => '127.0.0.1',
            LoginHistory::LOGGED_IN_AT => now(),
        ]);

        // Employee cannot view admin login-histories list
        Sanctum::actingAs($employee);
        $this->getJson('/api/login-histories/list')->assertForbidden();

        // Admin can list, show, export, and delete
        Sanctum::actingAs($admin);
        $listRes = $this->getJson('/api/login-histories/list?limit=10&page=1')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $historyId = $listRes->json('data.0.id');

        $this->getJson("/api/login-histories/{$historyId}")
            ->assertOk()
            ->assertJsonPath('data.id', $historyId);

        $this->get('/api/login-histories/export?format=csv')
            ->assertOk();

        $this->deleteJson("/api/login-histories/{$historyId}")
            ->assertOk();

        $this->assertSoftDeleted('login_histories', [
            'id' => $historyId,
            'deleted_by' => $admin->id,
        ]);
    }
}
