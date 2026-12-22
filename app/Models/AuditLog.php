<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'action',
        'description',
        'auditable_type',
        'table_name',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'http_method',
        'url',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit logs are strictly immutable and cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Audit logs are strictly immutable and cannot be deleted.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
