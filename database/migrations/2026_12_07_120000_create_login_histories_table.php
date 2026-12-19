<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->unsignedBigInteger('token_id')->nullable()->index();
            $table->string('login_status', 30)->default('success')->index();
            $table->string('failure_reason')->nullable();
            $table->string('ip_address', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->string('device_name')->nullable();
            $table->string('device_type', 30)->nullable()->index();
            $table->string('browser', 60)->nullable();
            $table->string('platform', 60)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('location')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('logged_in_at')->nullable()->index();
            $table->timestamp('logged_out_at')->nullable()->index();
            $table->commonColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_histories');
    }
};
