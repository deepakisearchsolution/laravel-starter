<?php

namespace App\Providers;

use App\Contracts\MediaStorageInterface;
use App\Enums\Status;
use App\Services\Storage\CloudinaryMediaStorage;
use App\Services\Storage\LocalMediaStorage;
use App\Services\Storage\S3MediaStorage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MediaStorageInterface::class, function (): MediaStorageInterface {
            return match (config('filesystems.media_disk', 'public')) {
                's3' => new S3MediaStorage,
                'cloudinary' => new CloudinaryMediaStorage,
                default => new LocalMediaStorage,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::whenQueryingForLongerThan(500, function (Connection $connection): void {
            Log::warning('Slow database query detected.', [
                'connection' => $connection->getName(),
                'elapsed_ms' => $connection->totalQueryDuration(),
            ]);
        });
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute((int) config('app.api_rate_limit', 60))
                ->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('auth', function (Request $request): Limit {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute((int) config('app.auth_rate_limit', 5))
                ->by($email.'|'.$request->ip());
        });

        /**
         * Add full common columns (status, created_at, created_by, updated_at, updated_by, deleted_at, deleted_by)
         * for new tables.
         */
        Blueprint::macro('commonColumns', function (): void {
            /** @var Blueprint $this */
            $this->unsignedTinyInteger('status')->default(Status::ACTIVE->value)->index();
            $this->timestamp('created_at')->nullable();
            $this->unsignedBigInteger('created_by')->nullable()->index();
            $this->timestamp('updated_at')->nullable();
            $this->unsignedBigInteger('updated_by')->nullable()->index();
            $this->timestamp('deleted_at')->nullable()->index();
            $this->unsignedBigInteger('deleted_by')->nullable()->index();
        });
    }
}
