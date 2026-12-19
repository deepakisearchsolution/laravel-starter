<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Mail\DynamicMail;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_can_request_forgot_password_and_reset_password_with_valid_code(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'student@example.com',
            'password' => 'oldpass123',
            'type' => UserType::EMPLOYEE->value,
        ]);
        $user->assignRole('employee');
        $user->createToken('old-device');

        $capturedOtp = null;

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'student@example.com',
        ])->assertOk()
            ->assertJsonPath('success', true);

        Mail::assertSent(DynamicMail::class, function (DynamicMail $mail) use (&$capturedOtp): bool {
            if (preg_match('/\b(\d{6})\b/', $mail->mailHtml, $matches)) {
                $capturedOtp = $matches[1];
            }

            return $mail->hasTo('student@example.com');
        });

        $this->assertNotNull($capturedOtp);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'student@example.com']);

        // Wrong code returns 400
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'student@example.com',
            'token' => '000000',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(400)
            ->assertJsonPath('success', false);

        // Valid code resets password, clears reset token, and revokes old tokens
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'student@example.com',
            'token' => $capturedOtp,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'student@example.com']);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_expired_reset_token_is_rejected(): void
    {
        User::factory()->create(['email' => 'expired@example.com']);

        DB::table('password_reset_tokens')->insert([
            'email' => 'expired@example.com',
            'token' => Hash::make('123456'),
            'created_at' => now()->subMinutes(120),
        ]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'expired@example.com',
            'token' => '123456',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertStatus(400)
            ->assertJsonPath('message', __('messages.auth.reset_token_expired'));
    }

    public function test_authenticated_user_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'email' => 'change@example.com',
            'password' => 'current123',
        ]);

        $otherToken = $user->createToken('other-device');
        $currentToken = $user->createToken('current-device')->plainTextToken;

        // Wrong current password fails
        $this->withToken($currentToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'wrong123',
                'password' => 'updated123',
                'password_confirmation' => 'updated123',
            ])->assertStatus(400)
            ->assertJsonPath('message', __('messages.auth.invalid_current_password'));

        // Correct current password succeeds and revokes other devices
        $this->withToken($currentToken)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'current123',
                'password' => 'updated123',
                'password_confirmation' => 'updated123',
            ])->assertOk()
            ->assertJsonPath('message', __('messages.auth.password_changed'));

        $this->assertTrue(Hash::check('updated123', $user->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $otherToken->accessToken->id]);
    }
}
