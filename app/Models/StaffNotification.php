<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StaffNotification extends Model
{
    // QR-code and Manual: check-ins, by how they were made. Members: sign-ups,
    // approvals and renewals.
    public const KINDS = ['QR-code', 'Manual', 'Members'];

    // The filter buttons. Members news has none and shows only under All.
    public const FILTERS = ['QR-code', 'Manual'];

    // Level => [icon, colour class]
    public const LEVELS = [
        'success' => ['check_circle', 'green'],
        'warning' => ['warning', 'orange'],
        'danger' => ['report', 'red'],
        'info' => ['info', 'blue'],
    ];

    protected $fillable = ['title', 'body', 'kind', 'level', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    /**
     * Posts a notification for the staff. [$method] is how the visit was
     * recorded ('QR Code' or 'Manual') and decides which filter it shows under.
     */
    public static function post(string $title, string $body, string $method, string $level): self
    {
        return static::create([
            'title' => $title,
            'body' => $body,
            'kind' => $method === 'QR Code' ? 'QR-code' : 'Manual',
            'level' => $level,
        ]);
    }

    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function getIconAttribute(): string
    {
        return self::LEVELS[$this->level][0] ?? 'notifications';
    }

    public function getColourAttribute(): string
    {
        return self::LEVELS[$this->level][1] ?? 'grey';
    }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }
}
