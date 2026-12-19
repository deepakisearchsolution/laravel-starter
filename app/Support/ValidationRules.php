<?php

namespace App\Support;

use App\Enums\ExportFormat;
use App\Enums\Status;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ValidationRules
{
    public static function name(bool $required = true, int $max = 255): array
    {
        return [
            $required ? 'required' : 'sometimes',
            'string',
            "max:{$max}",
        ];
    }

    public static function email(string $table = 'users', ?int $ignoreId = null, bool $required = true): array
    {
        return [
            $required ? 'required' : 'sometimes',
            'string',
            'email',
            'max:255',
            Rule::unique($table, 'email')->ignore($ignoreId)->whereNull('deleted_at'),
        ];
    }

    public static function phone(string $table = 'users', ?int $ignoreId = null, bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'string',
            'min:7',
            'max:20',
            'regex:/^[0-9+\-\s()]+$/',
            Rule::unique($table, 'phone')->ignore($ignoreId)->whereNull('deleted_at'),
        ];
    }

    public static function password(bool $required = true, bool $confirmed = true): array
    {
        $rules = [
            $required ? 'required' : 'nullable',
            'string',
            Password::min(8),
        ];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }

    public static function image(bool $required = false, int $maxKb = 2048): array
    {
        return [
            $required ? 'required' : 'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            "max:{$maxKb}",
        ];
    }

    /**
     * @return list<mixed>
     */
    public static function favicon(bool $required = false, int $maxKb = 1024): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'mimes:ico,png,jpg,jpeg,webp',
            "max:{$maxKb}",
        ];
    }

    public static function status(bool $required = false): array
    {
        return [
            $required ? 'required' : 'sometimes',
            'integer',
            Rule::in(Status::values()),
        ];
    }

    public static function enum(string $enumClass, bool $required = true): array
    {
        return [
            $required ? 'required' : 'sometimes',
            Rule::enum($enumClass),
        ];
    }

    public static function tableQuery(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'sort_by' => ['nullable', 'string', 'max:100'],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'last_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'integer', Rule::in(Status::values())],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ];
    }

    public static function loginEmail(): array
    {
        return ['required', 'string', 'email', 'max:255'];
    }

    public static function loginPassword(): array
    {
        return ['required', 'string'];
    }

    public static function deviceName(): array
    {
        return ['sometimes', 'string', 'max:255'];
    }

    public static function roleName(?int $ignoreId = null): array
    {
        return [
            'required',
            'string',
            'max:255',
            Rule::unique('roles', 'name')->ignore($ignoreId),
        ];
    }

    public static function rolesArray(bool $required = false): array
    {
        return [$required ? 'required' : 'sometimes', 'array'];
    }

    public static function roleItem(): array
    {
        return ['string', 'exists:roles,name'];
    }

    public static function permissionsArray(bool $required = false): array
    {
        return [$required ? 'required' : 'sometimes', 'array'];
    }

    public static function permissionItem(): array
    {
        return ['string', 'exists:permissions,name'];
    }

    public static function enumFilter(string $enumClass): array
    {
        return ['nullable', Rule::enum($enumClass)];
    }

    public static function exportFormat(bool $required = false): array
    {
        return [
            $required ? 'required' : 'sometimes',
            Rule::in(ExportFormat::values()),
        ];
    }
}
