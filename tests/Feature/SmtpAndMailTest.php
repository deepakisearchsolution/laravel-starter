<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Mail\DynamicMail;
use App\Models\EmailLog;
use App\Models\SmtpSetting;
use App\Models\User;
use App\Services\SmtpService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SmtpAndMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_smtp_service_falls_back_to_env_when_db_setting_missing_and_uses_db_when_present(): void
    {
        $service = app(SmtpService::class);

        $envConfig = $service->resolveConfig();
        $this->assertSame('env', $envConfig['source']);

        SmtpSetting::create([
            SmtpSetting::KEY => 'admissions',
            SmtpSetting::MAILER => 'array',
            SmtpSetting::HOST => 'smtp.school.test',
            SmtpSetting::PORT => 587,
            SmtpSetting::USERNAME => 'admissions@school.test',
            SmtpSetting::PASSWORD => 'secret-smtp-pass',
            SmtpSetting::ENCRYPTION => 'tls',
            SmtpSetting::FROM_ADDRESS => 'admissions@school.test',
            SmtpSetting::FROM_NAME => 'School Admissions',
            SmtpSetting::IS_DEFAULT => true,
        ]);

        $dbConfig = $service->resolveConfig();
        $this->assertSame('database', $dbConfig['source']);
        $this->assertSame('admissions', $dbConfig['key']);
        $this->assertSame('smtp.school.test', $dbConfig['host']);
    }

    public function test_admin_can_crud_smtp_settings_and_send_test_mail_with_cc_bcc_via_cron(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        // Create SMTP setting via API
        $createRes = $this->postJson('/api/smtp-settings', [
            'key' => 'primary',
            'mailer' => 'array',
            'host' => 'smtp.example.com',
            'port' => 587,
            'username' => 'noreply@example.com',
            'password' => 'top-secret',
            'encryption' => 'tls',
            'from_address' => 'noreply@example.com',
            'from_name' => 'Starter App',
            'reply_to_address' => 'support@example.com',
            'reply_to_name' => 'Support',
            'is_default' => true,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.key', 'primary')
            ->assertJsonPath('data.has_password', true)
            ->assertJsonMissingPath('data.password');

        // Send Test Mail (queued for cron by default) with To, CC, BCC
        $testMailRes = $this->postJson('/api/smtp-settings/test', [
            'to' => ['student@example.com'],
            'cc' => ['parent@example.com'],
            'bcc' => ['principal@example.com'],
            'subject' => 'Welcome Test Mail',
            'message' => 'Testing SMTP with tracking.',
            'smtp_key' => 'primary',
        ]);

        $testMailRes->assertOk()
            ->assertJsonPath('data.mail_status', EmailLog::STATUS_PENDING)
            ->assertJsonPath('data.smtp_key', 'primary');

        $trackingId = $testMailRes->json('data.tracking_id');

        // Run cron command to process pending queue
        $this->artisan('mail:process-queue --limit=10')
            ->expectsOutputToContain('Processed: 1 | Sent: 1 | Failed: 0')
            ->assertSuccessful();

        Mail::assertSent(DynamicMail::class, function (DynamicMail $mail): bool {
            return $mail->hasTo('student@example.com')
                && $mail->hasCc('parent@example.com')
                && $mail->hasBcc('principal@example.com')
                && $mail->hasSubject('Welcome Test Mail');
        });

        $this->assertDatabaseHas('email_logs', [
            'tracking_id' => $trackingId,
            'mail_status' => EmailLog::STATUS_SENT,
        ]);

        // Simulate email client loading tracking pixel (without X-API-KEY or Bearer token)
        $this->withoutHeader('X-API-KEY')
            ->get("/api/mail/track/{$trackingId}.png")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $log = EmailLog::where('tracking_id', $trackingId)->firstOrFail();
        $this->assertSame(1, $log->open_count);
        $this->assertNotNull($log->opened_at);

        // Email logs list & export
        $this->withHeader('X-API-KEY', 'test-api-key')
            ->getJson('/api/email-logs/list?limit=10&page=1')
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->get('/api/email-logs/export?format=csv')
            ->assertOk();
    }

    public function test_send_mail_helper_works_immediately_with_send_now(): void
    {
        Mail::fake();

        $log = sendMail([
            'to' => 'teacher@example.com',
            'cc' => 'hod@example.com',
            'subject' => 'Helper Mail Test',
            'html' => '<p>Hello from helper</p>',
            'send_now' => true,
        ]);

        $this->assertSame(EmailLog::STATUS_SENT, $log->mail_status);
        $this->assertStringContainsString("/api/mail/track/{$log->tracking_id}.png", (string) $log->body_html);
    }
}
