<?php

namespace App\Http\Resources;

use App\Enums\Status;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Http\Request;

class UserResource extends BaseResource
{
    /**
     * Lightweight payload for list endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toList(Request $request): array
    {
        $type = $this->resolveType();
        $status = $this->resolveStatus();

        return [
            User::ID => $this->{User::ID},
            User::NAME => $this->{User::NAME},
            User::EMAIL => $this->{User::EMAIL},
            User::PHONE => $this->{User::PHONE},
            User::AVATAR => getMediaUrl($this->{User::AVATAR}),
            User::TYPE => $type?->value ?? $this->{User::TYPE},
            'type_label' => $type?->label(),
            User::STATUS => $status?->value ?? (int) $this->{User::STATUS},
            'status_label' => $status?->label(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()),
            User::CREATED_AT_COL => formatAppDate($this->{User::CREATED_AT_COL}, 'display'),
        ];
    }

    /**
     * Full payload for show/auth/create/update endpoints.
     *
     * @return array<string, mixed>
     */
    protected function toDetail(Request $request): array
    {
        $type = $this->resolveType();
        $status = $this->resolveStatus();

        return [
            User::ID => $this->{User::ID},
            User::NAME => $this->{User::NAME},
            User::EMAIL => $this->{User::EMAIL},
            User::PHONE => $this->{User::PHONE},
            User::AVATAR => getMediaUrl($this->{User::AVATAR}),
            User::TYPE => $type?->value ?? $this->{User::TYPE},
            'type_label' => $type?->label(),
            User::STATUS => $status?->value ?? (int) $this->{User::STATUS},
            'status_label' => $status?->label(),
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()),
            'permissions' => $this->when(
                $this->relationLoaded('permissions') || $this->relationLoaded('roles'),
                fn () => $this->getAllPermissions()->pluck('name')->values()
            ),
            User::CREATED_BY => $this->{User::CREATED_BY},
            User::UPDATED_BY => $this->{User::UPDATED_BY},
            User::CREATED_AT_COL => formatAppDate($this->{User::CREATED_AT_COL}, 'datetime'),
            'created_at_formatted' => formatAppDate($this->{User::CREATED_AT_COL}, 'display'),
            User::UPDATED_AT_COL => formatAppDate($this->{User::UPDATED_AT_COL}, 'datetime'),
        ];
    }

    private function resolveType(): ?UserType
    {
        $value = $this->{User::TYPE};

        return $value instanceof UserType ? $value : UserType::tryFrom((string) $value);
    }

    private function resolveStatus(): ?Status
    {
        $value = $this->{User::STATUS};

        return $value instanceof Status ? $value : Status::tryFrom((int) $value);
    }
}
