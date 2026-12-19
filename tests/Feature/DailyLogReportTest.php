<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Enums\UserType;
use App\Mail\DynamicMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DailyLogReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_log_report_is_skipped_when_log_file_does_not_exist(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'super@example.com',
            'type' => UserType::SUPER_ADMIN->value,
            'status' => Status::ACTIVE->value,
        ]);

        $missingDate = '2099-01-01';
        $this->artisan("log:send-daily --date={$missingDate}")
            ->expectsOutputToContain("No log file created for {$missingDate}")
            ->assertSuccessful();

        Mail::assertNothingSent();
        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_daily_log_report_sends_attachment_only_to_active_super_admins(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'superadmin@example.com',
            'type' => UserType::SUPER_ADMIN->value,
            'status' => Status::ACTIVE->value,
        ]);

        User::factory()->create([
            'email' => 'inactive.super@example.com',
            'type' => UserType::SUPER_ADMIN->value,
            'status' => Status::INACTIVE->value,
        ]);

        User::factory()->create([
            'email' => 'employee@example.com',
            'type' => UserType::EMPLOYEE->value,
            'status' => Status::ACTIVE->value,
        ]);

        $testDate = '2099-12-31';
        $logPath = storage_path("logs/laravel-{$testDate}.log");
        file_put_contents($logPath, "[2099-12-31 10:00:00] local.ERROR: Sample error\n[2099-12-31 11:00:00] local.WARNING: Sample warning\n");

        try {
            $this->artisan("log:send-daily --date={$testDate}")
                ->expectsOutputToContain('superadmin@example.com')
                ->assertSuccessful();

            Mail::assertSent(DynamicMail::class, function (DynamicMail $mail) use ($logPath): bool {
                return $mail->hasTo('superadmin@example.com')
                    && ! $mail->hasTo('inactive.super@example.com')
                    && ! $mail->hasTo('employee@example.com')
                    && in_array($logPath, $mail->mailAttachments, true);
            });

            $this->assertDatabaseCount('email_logs', 1);
        } finally {
            if (is_file($logPath)) {
                @unlink($logPath);
            }
        }
    }
}
