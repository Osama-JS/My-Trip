<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LivePresence extends Model
{
    protected $fillable = [
        'session_key',
        'user_id',
        'channel',
        'visitor_type',
        'device_type',
        'platform',
        'browser',
        'ip_address',
        'current_path',
        'page_label',
        'http_method',
        'user_agent',
        'first_seen_at',
        'last_seen_at',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at'  => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope records active within the given number of minutes.
     */
    public function scopeActiveWithin(Builder $query, int $minutes = 5): Builder
    {
        return $query->where('last_seen_at', '>=', now()->subMinutes($minutes));
    }
}
