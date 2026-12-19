<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tracking_id')->unique();
            $table->unsignedBigInteger('smtp_setting_id')->nullable()->index();
            $table->string('smtp_key', 60)->nullable()->index();
            $table->json('to_emails');
            $table->json('cc_emails')->nullable();
            $table->json('bcc_emails')->nullable();
            $table->string('subject');
            $table->longText('body_html')->nullable();
            $table->string('view_name')->nullable();
            $table->json('view_data')->nullable();
            $table->json('attachments')->nullable();
            $table->string('mail_status', 30)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('queued_at')->nullable()->index();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('opened_at')->nullable()->index();
            $table->unsignedInteger('open_count')->default(0);
            $table->string('last_opened_ip', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->commonColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
    }
};
