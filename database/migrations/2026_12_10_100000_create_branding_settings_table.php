<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branding_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('website_logo')->nullable();
            $table->string('website_favicon')->nullable();
            $table->string('meta_favicon')->nullable();
            $table->string('app_favicon')->nullable();
            $table->commonColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branding_settings');
    }
};
