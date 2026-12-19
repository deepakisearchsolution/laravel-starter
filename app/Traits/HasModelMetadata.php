<?php

namespace App\Traits;

trait HasModelMetadata
{
    public static function tableName(): string
    {
        return defined(static::class.'::TABLE') ? (string) constant(static::class.'::TABLE') : (new static)->getTable();
    }

    public static function displayColumn(): string
    {
        return defined(static::class.'::NAME') ? (string) constant(static::class.'::NAME') : 'name';
    }

    public static function exportColumns(): array
    {
        return defined(static::class.'::COLUMN') ? (array) constant(static::class.'::COLUMN') : ['id' => 'ID'];
    }
}
