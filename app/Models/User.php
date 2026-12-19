<?php

namespace App\Models;

use App\Enums\UserType;
use App\Traits\HasAuditColumns;
use App\Traits\HasModelMetadata;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasAuditColumns, HasFactory, HasModelMetadata, HasRoles, Notifiable;

    public const TABLE = 'users';

    public const ID = 'id';

    public const NAME = 'name';

    public const EMAIL = 'email';

    public const PHONE = 'phone';

    public const PASSWORD = 'password';

    public const AVATAR = 'avatar';

    public const TYPE = 'type';

    public const STATUS = 'status';

    public const CREATED_AT_COL = 'created_at';

    public const CREATED_BY = 'created_by';

    public const UPDATED_AT_COL = 'updated_at';

    public const UPDATED_BY = 'updated_by';

    public const DELETED_AT_COL = 'deleted_at';

    public const DELETED_BY = 'deleted_by';

    /**
     * Columns & headers used when exporting users.
     *
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::NAME => 'Name',
        self::EMAIL => 'Email',
        self::PHONE => 'Phone',
        self::TYPE => 'User Type',
        self::STATUS => 'Status',
        self::CREATED_AT_COL => 'Created At',
    ];

    protected $table = self::TABLE;

    protected string $guard_name = 'web';

    /**
     * @var list<string>
     */
    protected $fillable = [
        self::NAME,
        self::EMAIL,
        self::PHONE,
        self::PASSWORD,
        self::AVATAR,
        self::TYPE,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        self::PASSWORD,
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            self::PASSWORD => 'hashed',
            self::TYPE => UserType::class,
        ];
    }

    /**
     * Resolve full URL for user avatar.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => getMediaUrl($this->avatar),
        );
    }
}
