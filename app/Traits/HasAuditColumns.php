<?php

namespace App\Traits;

use App\Enums\Status;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

trait HasAuditColumns
{
    use SoftDeletes;

    /**
     * Automatically merge common audit fillable fields and status cast onto every model using this trait.
     */
    public function initializeHasAuditColumns(): void
    {
        $this->fillable = array_values(array_unique(array_merge($this->fillable, [
            'status',
            'created_by',
            'updated_by',
            'deleted_by',
        ])));

        if (! isset($this->casts['status'])) {
            $this->casts['status'] = Status::class;
        }
    }

    public static function bootHasAuditColumns(): void
    {
        static::creating(function ($model): void {
            if ($model->getAttribute('status') === null) {
                $model->setAttribute('status', Status::ACTIVE->value);
            }

            if (Auth::id() && $model->getAttribute('created_by') === null) {
                $model->setAttribute('created_by', Auth::id());
            }
        });

        static::updating(function ($model): void {
            if (Auth::id()) {
                $model->setAttribute('updated_by', Auth::id());
            }
        });

        static::deleting(function ($model): void {
            if (Auth::id() && ! $model->isForceDeleting()) {
                $model->setAttribute('deleted_by', Auth::id());
                $model->saveQuietly();
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
