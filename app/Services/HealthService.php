<?php

namespace App\Services;

use App\Support\DateHelper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class HealthService
{
    public function check(): array
    {
        $requestStart = defined('LARAVEL_START') ? LARAVEL_START : microtime(true);

        $database = $this->checkDatabase();
        $cache = $this->checkCache();
        $storage = $this->checkStorage();

        $healthy = $database['status'] === 'ok'
            && $cache['status'] === 'ok'
            && $storage['status'] === 'ok';

        if (app()->isProduction()) {
            return [
                'healthy' => $healthy,
                'report' => [
                    'status' => $healthy ? 'healthy' : 'degraded',
                    'timestamp' => DateHelper::formatDateTime(now()),
                ],
            ];
        }

        return [
            'healthy' => $healthy,
            'report' => [
                'status' => $healthy ? 'healthy' : 'degraded',
                'timestamp' => DateHelper::formatDateTime(now()),
                'app' => [
                    'name' => config('app.name'),
                    'env' => app()->environment(),
                    'debug' => (bool) config('app.debug'),
                    'laravel_version' => app()->version(),
                    'php_version' => PHP_VERSION,
                    'timezone' => config('app.timezone'),
                ],
                'checks' => [
                    'database' => $database,
                    'cache' => $cache,
                    'storage' => $storage,
                ],
                'resources' => [
                    'execution_time_ms' => round((microtime(true) - $requestStart) * 1000, 2),
                    'memory' => $this->memoryMetrics(),
                    'disk' => $this->diskMetrics(),
                    'cpu_load_avg' => function_exists('sys_getloadavg') ? (sys_getloadavg() ?: null) : null,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkDatabase(): array
    {
        $start = microtime(true);
        $connection = DB::connection();

        try {
            $connection->enableQueryLog();
            $connection->flushQueryLog();
            $connection->select('SELECT 1 AS ping');
            $queries = $connection->getQueryLog();
            $connection->disableQueryLog();

            $formattedQueries = array_map(static fn (array $q): array => [
                'sql' => $q['query'],
                'bindings' => $q['bindings'],
                'time_ms' => $q['time'],
            ], $queries);

            return [
                'status' => 'ok',
                'driver' => $connection->getDriverName(),
                'database' => $connection->getDatabaseName(),
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'query_count' => count($formattedQueries),
                'queries' => $formattedQueries,
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'driver' => $connection->getDriverName(),
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function checkCache(): array
    {
        $start = microtime(true);
        $key = 'health_check_ping';

        try {
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            return [
                'status' => $value === 'ok' ? 'ok' : 'error',
                'driver' => config('cache.default'),
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'driver' => config('cache.default'),
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function checkStorage(): array
    {
        $start = microtime(true);
        $probeFile = '.health_probe';

        try {
            $disk = Storage::disk('public');
            $disk->put($probeFile, 'ok');
            $exists = $disk->exists($probeFile);
            $disk->delete($probeFile);

            return [
                'status' => $exists ? 'ok' : 'error',
                'disk' => 'public',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 'error',
                'disk' => 'public',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function memoryMetrics(): array
    {
        return [
            'current_mb' => round(memory_get_usage(true) / 1048576, 2),
            'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
            'limit' => ini_get('memory_limit'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function diskMetrics(): array
    {
        $path = base_path();
        $total = @disk_total_space($path);
        $free = @disk_free_space($path);

        if ($total === false || $free === false || $total <= 0) {
            return [
                'free_gb' => null,
                'total_gb' => null,
                'used_percent' => null,
            ];
        }

        $used = $total - $free;

        return [
            'free_gb' => round($free / 1073741824, 2),
            'total_gb' => round($total / 1073741824, 2),
            'used_percent' => round(($used / $total) * 100, 2),
        ];
    }
}
