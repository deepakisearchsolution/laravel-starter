<?php

use App\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'is_active')) {
                $table->dropIndex(['is_active']);
                $table->dropColumn('is_active');
            }

            $table->unsignedTinyInteger('status')->default(Status::ACTIVE->value)->index()->after('type');
            $table->unsignedBigInteger('created_by')->nullable()->index()->after('created_at');
            $table->unsignedBigInteger('updated_by')->nullable()->index()->after('updated_at');
            $table->timestamp('deleted_at')->nullable()->index()->after('updated_by');
            $table->unsignedBigInteger('deleted_by')->nullable()->index()->after('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['status', 'created_by', 'updated_by', 'deleted_at', 'deleted_by']);
            $table->boolean('is_active')->default(true)->index()->after('type');
        });
    }
};
