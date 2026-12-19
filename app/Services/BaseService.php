<?php

namespace App\Services;

use App\Enums\ExportFormat;
use App\Jobs\ExportRecordsJob;
use App\Traits\HandlesExport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

abstract class BaseService
{
    use HandlesExport;

    public static ?int $lastTotal = null;

    protected Model $model;

    /**
     * Relations always eager-loaded to prevent N+1 queries.
     *
     * @var list<string>
     */
    protected array $defaultRelations = [];

    /**
     * Columns searched when `search` filter is provided.
     *
     * @var list<string>
     */
    protected array $searchableColumns = [];

    /**
     * Whitelisted columns allowed for sorting.
     *
     * @var list<string>
     */
    protected array $sortableColumns = ['id', 'created_at'];

    protected string $defaultSortColumn = 'id';

    protected string $defaultSortDirection = 'desc';

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    /**
     * Resolve input array from FormRequest, Request, array, or global request().
     *
     * @param  Request|array<string, mixed>|null  $input
     * @param  list<string>|null  $only
     * @return array<string, mixed>
     */
    protected function resolveInput(Request|array|null $input = null, ?array $only = null): array
    {
        $input ??= request();

        if ($input instanceof FormRequest) {
            $data = $input->validated();

            return $only !== null ? array_intersect_key($data, array_flip($only)) : $data;
        }

        if ($input instanceof Request) {
            return $only !== null ? $input->only($only) : $input->all();
        }

        return $only !== null ? array_intersect_key($input, array_flip($only)) : $input;
    }

    /**
     * Base query builder with eager loading to prevent N+1 queries.
     *
     * @param  list<string>  $relations
     */
    public function query(array $relations = []): Builder
    {
        $with = $relations !== [] ? $relations : $this->defaultRelations;

        return $this->model->newQuery()->with($with);
    }

    /**
     * Apply common search, status, date-range, and custom filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function applyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search']) && $this->searchableColumns !== []) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search): void {
                foreach ($this->searchableColumns as $index => $column) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $q->{$method}($column, 'like', "%{$search}%");
                }
            });
        }

        if (array_key_exists('status', $filters) && $filters['status'] !== null && $filters['status'] !== '') {
            $query->where('status', (int) $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->where('created_at', '>=', Carbon::parse((string) $filters['from_date'])->startOfDay());
        }

        if (! empty($filters['to_date'])) {
            $query->where('created_at', '<=', Carbon::parse((string) $filters['to_date'])->endOfDay());
        }

        return $this->applyCustomFilters($query, $filters);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): Builder
    {
        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function applySorting(Builder $query, array $filters): Builder
    {
        $sortBy = (string) ($filters['sort_by'] ?? $this->defaultSortColumn);
        if (! in_array($sortBy, $this->sortableColumns, true)) {
            $sortBy = $this->defaultSortColumn;
        }

        $sortDir = strtolower((string) ($filters['sort_dir'] ?? $this->defaultSortDirection));
        if (! in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = $this->defaultSortDirection;
        }

        return $query->orderBy($sortBy, $sortDir);
    }

    /**
     * Fetch records with optional Keyset/Seek (`last_id` + `limit`) or ID-deferred (`limit` + `page`) pagination.
     * Does NOT use Laravel's paginate() or skip() on full-row queries.
     *
     * @param  Request|array<string, mixed>|null  $request
     * @param  list<string>  $relations
     * @return Collection<int, Model>
     */
    public function list(Request|array|null $request = null, array $relations = []): Collection
    {
        $filters = $this->resolveInput($request);
        $baseQuery = $this->query($relations);
        $this->applyFilters($baseQuery, $filters);
        $this->applySorting($baseQuery, $filters);

        $limit = isset($filters['limit']) && $filters['limit'] !== ''
            ? min(max((int) $filters['limit'], 1), 100)
            : null;

        // 1. Keyset / Seek pagination (zero OFFSET / skip): direct WHERE id < / > last_id
        if (! empty($filters['last_id'])) {
            $lastId = (int) $filters['last_id'];
            $perPage = $limit ?? 15;
            $keyName = $this->model->getKeyName();
            $sortDir = strtolower((string) ($filters['sort_dir'] ?? $this->defaultSortDirection));
            $operator = $sortDir === 'asc' ? '>' : '<';

            $countQuery = $this->model->newQuery();
            $this->applyFilters($countQuery, $filters);
            $total = $countQuery->count();

            $seekQuery = clone $baseQuery;
            $items = $seekQuery->where($keyName, $operator, $lastId)->limit($perPage)->get();

            self::$lastTotal = $total;

            return $items;
        }

        // 2. Limit + Page pagination using ID-only deferred lookup (no heavy row/relation scan on skipped rows)
        if ($limit !== null) {
            $page = max((int) ($filters['page'] ?? 1), 1);
            $keyName = $this->model->getKeyName();

            $countQuery = $this->model->newQuery();
            $this->applyFilters($countQuery, $filters);
            $total = $countQuery->count();

            $idQuery = $this->model->newQuery()->select($keyName);
            $this->applyFilters($idQuery, $filters);
            $this->applySorting($idQuery, $filters);

            $ids = $idQuery->offset(($page - 1) * $limit)->limit($limit)->pluck($keyName);

            $items = $ids->isEmpty()
                ? new Collection
                : $this->applySorting($this->query($relations)->whereIn($keyName, $ids), $filters)->get();

            self::$lastTotal = $total;

            return $items;
        }

        // 3. Full filtered list when neither limit nor last_id is provided
        $items = $baseQuery->get();
        self::$lastTotal = $items->count();

        return $items;
    }

    /**
     * Lightweight query selecting only id and display column for dropdowns.
     *
     * @param  Request|array<string, mixed>|null  $request
     * @return Collection<int, Model>
     */
    public function dropdown(Request|array|null $request = null): Collection
    {
        $filters = $this->resolveInput($request, ['search', 'type', 'status']);
        $modelClass = $this->model::class;
        $labelColumn = method_exists($modelClass, 'displayColumn')
            ? $modelClass::displayColumn()
            : 'name';

        $query = $this->model->newQuery()->select(['id', $labelColumn]);
        $this->applyFilters($query, $filters);

        return $query->orderBy($labelColumn)->get();
    }

    /**
     * Export filtered records in xlsx, csv, xls, or pdf format.
     *
     * @param  Request|array<string, mixed>|null  $request
     * @param  list<string>  $relations
     */
    public function export(
        ?string $title = null,
        Request|array|null $request = null,
        array $relations = []
    ): Response {
        $filters = $this->resolveInput($request);
        $format = (string) ($filters['format'] ?? ExportFormat::XLSX->value);
        unset($filters['limit'], $filters['page'], $filters['last_id']);

        if (! empty($filters['async'])) {
            unset($filters['async']);
            ExportRecordsJob::dispatch(
                serviceClass: static::class,
                filters: $filters,
                title: $title,
                notifyEmail: Auth::user()?->email
            );

            return apiSuccessResponse(['queued' => true], __('messages.common.export_queued'), 202);
        }

        $records = $this->list($filters, $relations);
        $modelClass = $this->model::class;
        $prefix = method_exists($modelClass, 'tableName')
            ? $modelClass::tableName()
            : $this->model->getTable();

        return $this->exportRecords(
            records: $records,
            format: $format,
            filenamePrefix: $prefix,
            modelClass: $modelClass,
            title: $title
        );
    }

    /**
     * Generate a single export file via chunkById(500) and store it on the active media disk.
     *
     * @param  array<string, mixed>  $filters
     * @return array{path: string, url: ?string}
     */
    public function generateExportFile(array $filters = [], ?string $title = null, array $relations = []): array
    {
        $format = (string) ($filters['format'] ?? ExportFormat::XLSX->value);
        $modelClass = $this->model::class;
        $prefix = method_exists($modelClass, 'tableName')
            ? $modelClass::tableName()
            : $this->model->getTable();

        $query = $this->query($relations);
        $this->applyFilters($query, $filters);

        $tempPath = storage_path('app/export_'.Str::uuid()->toString().'.'.$format);

        try {
            $this->writeChunkedExportToPath(
                query: $query,
                tempPath: $tempPath,
                format: $format,
                modelClass: $modelClass,
                title: $title
            );

            $disk = (string) config('filesystems.media_disk', 'public');
            $destination = sprintf('exports/%s_%s.%s', $prefix, now()->format('Ymd_His'), $format);

            $stream = fopen($tempPath, 'rb');
            if ($stream !== false) {
                try {
                    Storage::disk($disk)->put($destination, $stream);
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }

            return [
                'path' => $destination,
                'url' => getMediaUrl($destination),
            ];
        } finally {
            if (is_file($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * @param  list<string>  $relations
     */
    public function findById(int|string $id, array $relations = []): Model
    {
        return $this->query($relations)->findOrFail($id);
    }

    public function create(Request|array|null $request = null): Model
    {
        $data = $this->resolveInput($request);

        return DB::transaction(function () use ($data): Model {
            $prepared = $this->beforeCreate($data);
            $record = $this->model->newQuery()->create($prepared);
            $this->afterCreate($record, $data);

            return $record->fresh($this->defaultRelations);
        });
    }

    /**
     * Update a record inside a database transaction.
     *
     * @param  Request|array<string, mixed>|null  $request
     */
    public function update(Model|int|string $modelOrId, Request|array|null $request = null): Model
    {
        $data = $this->resolveInput($request);

        return DB::transaction(function () use ($modelOrId, $data): Model {
            $existing = $modelOrId instanceof Model
                ? $modelOrId
                : $this->findById($modelOrId);

            $prepared = $this->beforeUpdate($existing, $data);
            $existing->update($prepared);
            $this->afterUpdate($existing, $data);

            return $existing->fresh($this->defaultRelations);
        });
    }

    /**
     * Delete a record inside a database transaction.
     */
    public function delete(Model|int|string $modelOrId): bool
    {
        return DB::transaction(function () use ($modelOrId): bool {
            $existing = $modelOrId instanceof Model
                ? $modelOrId
                : $this->findById($modelOrId);

            $this->beforeDelete($existing);
            $deleted = (bool) $existing->delete();
            $this->afterDelete($existing);

            return $deleted;
        });
    }

    /**
     * Restore a soft-deleted record inside a database transaction.
     */
    public function restore(int|string $id): Model
    {
        return DB::transaction(function () use ($id): Model {
            /** @var Model $record */
            $record = $this->model->newQuery()->withTrashed()->findOrFail($id);
            $record->restore();

            return $record->fresh($this->defaultRelations);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeCreate(array $data): array
    {
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function afterCreate(Model $record, array $data): void {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function beforeUpdate(Model $existing, array $data): array
    {
        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function afterUpdate(Model $record, array $data): void {}

    protected function beforeDelete(Model $existing): void {}

    protected function afterDelete(Model $existing): void {}
}
