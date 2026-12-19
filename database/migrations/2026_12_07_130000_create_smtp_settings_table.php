<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smtp_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('mailer', 30)->default('smtp');
            $table->string('host');
            $table->unsignedInteger('port')->default(587);
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('encryption', 20)->nullable();
            $table->string('from_address');
            $table->string('from_name');
            $table->string('reply_to_address')->nullable();
            $table->string('reply_to_name')->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->commonColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smtp_settings');
    }
};
