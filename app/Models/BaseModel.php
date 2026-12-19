<?php

namespace App\Models;

use App\Traits\HasAuditColumns;
use App\Traits\HasModelMetadata;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use HasAuditColumns, HasModelMetadata;

    public const ID = 'id';

    public const NAME = 'name';

    public const STATUS = 'status';

    public const CREATED_AT_COL = 'created_at';

    public const CREATED_BY = 'created_by';

    public const UPDATED_AT_COL = 'updated_at';

    public const UPDATED_BY = 'updated_by';

    public const DELETED_AT_COL = 'deleted_at';

    public const DELETED_BY = 'deleted_by';

    /**
     * Default export columns. Override in child models.
     *
     * @var array<string, string>
     */
    public const COLUMN = [
        self::ID => 'ID',
        self::NAME => 'Name',
        self::STATUS => 'Status',
        self::CREATED_AT_COL => 'Created At',
    ];
}
