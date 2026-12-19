<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Jobs\ExportRecordsJob;
use App\Mail\DynamicMail;
use App\Models\User;
use App\Services\SmtpService;
use App\Services\UserService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QueuedExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_async_export_dispatches_queued_job_and_returns_202(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['type' => UserType::ADMIN->value]);
        $admin->assignRole('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/users/export?format=xlsx&async=1')
            ->assertStatus(202)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.queued', true);

        Queue::assertPushed(ExportRecordsJob::class, function (ExportRecordsJob $job) use ($admin): bool {
            return $job->serviceClass === UserService::class
                && $job->notifyEmail === $admin->email;
        });
    }

    public function test_export_records_job_generates_single_xlsx_file_via_chunking_and_notifies_user(): void
    {
        Storage::fake('public');
        Mail::fake();

        User::factory()->count(5)->create(['type' => UserType::EMPLOYEE->value]);

        $job = new ExportRecordsJob(
            serviceClass: UserService::class,
            filters: ['format' => 'xlsx'],
            title: 'Users Report',
            notifyEmail: 'admin@example.com'
        );

        $job->handle(app(SmtpService::class));

        $files = Storage::disk('public')->files('exports');
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.xlsx', $files[0]);

        Mail::assertSent(DynamicMail::class, function (DynamicMail $mail): bool {
            return $mail->hasTo('admin@example.com');
        });
    }
}
