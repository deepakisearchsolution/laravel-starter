<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseResource extends JsonResource
{
    public const MODE_DETAIL = 'detail';

    public const MODE_LIST = 'list';

    public const MODE_DROPDOWN = 'dropdown';

    public const MODE_PUBLIC = 'public';

    private string $resourceMode = self::MODE_DETAIL;

    public function mode(string $mode): static
    {
        $this->resourceMode = $mode;

        return $this;
    }

    public static function listCollection(mixed $resource): AnonymousResourceCollection
    {
        $collection = static::collection($resource);
        $collection->collection->each(fn (self $item): self => $item->mode(self::MODE_LIST));

        return $collection;
    }

    public static function dropdownCollection(mixed $resource): AnonymousResourceCollection
    {
        $collection = static::collection($resource);
        $collection->collection->each(fn (self $item): self => $item->mode(self::MODE_DROPDOWN));

        return $collection;
    }

    public static function publicCollection(mixed $resource): AnonymousResourceCollection
    {
        $collection = static::collection($resource);
        $collection->collection->each(fn (self $item): self => $item->mode(self::MODE_PUBLIC));

        return $collection;
    }

    public static function publicResource(mixed $resource): static
    {
        return (new static($resource))->mode(self::MODE_PUBLIC);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return match ($this->resourceMode) {
            self::MODE_LIST => $this->toList($request),
            self::MODE_DROPDOWN => $this->toDropdown($request),
            self::MODE_PUBLIC => $this->toPublic($request),
            default => $this->toDetail($request),
        };
    }

    /**
     * Full payload for detail/show/create/update responses.
     *
     * @return array<string, mixed>
     */
    abstract protected function toDetail(Request $request): array;

    /**
     * Lightweight payload for list endpoints to minimize memory and network load.
     *
     * @return array<string, mixed>
     */
    protected function toList(Request $request): array
    {
        return $this->toDetail($request);
    }

    /**
     * Public-safe payload for unauthenticated frontend endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toPublic(Request $request): array
    {
        return $this->toDetail($request);
    }

    /**
     * Minimal id + value payload for dropdowns.
     *
     * @return array<string, mixed>
     */
    protected function toDropdown(Request $request): array
    {
        $modelClass = $this->resource::class;
        $valueColumn = method_exists($modelClass, 'displayColumn')
            ? $modelClass::displayColumn()
            : 'name';

        return [
            'id' => $this->resource->getKey(),
            'value' => $this->resource->getAttribute($valueColumn),
        ];
    }
}
