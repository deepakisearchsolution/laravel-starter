<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DropdownResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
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
