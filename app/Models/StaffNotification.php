<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class StaffNotification extends Model
{
    // QR-code: scans at the gate. Manual: everything done at the front desk,
    // time ins and outs by hand, walk-ins, sign-ups, approvals and renewals.
    public const KINDS = ['QR-code', 'Manual'];

    // The filter buttons beside All.
    public const FILTERS = self::KINDS;

    // Level => [icon, colour class]
    public const LEVELS = [
        'success' => ['check_circle', 'green'],
        'warning' => ['warning', 'orange'],
        'danger' => ['report', 'red'],
        'info' => ['info', 'blue'],
    ];

    protected $fillable = ['title', 'body', 'kind', 'level', 'read_at', 'owner_read_at'];

    protected $casts = ['read_at' => 'datetime', 'owner_read_at' => 'datetime'];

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

    /**
     * Like [post], but skipped when the same title was already posted within
     * [$minutes] (with the same body too, when [$sameBody], or a body matching
     * the SQL pattern [$like]). Keeps one person scanning again and again from
     * filling the list. Null when skipped.
     */
    public static function postOnce(string $title, string $body, string $method, string $level, int $minutes, bool $sameBody = true, ?string $like = null): ?self
    {
        $recent = static::where('title', $title)
            ->when($sameBody, fn ($query) => $query->where('body', $body))
            ->when($like !== null, fn ($query) => $query->where('body', 'like', $like))
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->exists();

        return $recent ? null : static::post($title, $body, $method, $level);
    }

    /**
     * Each portal keeps its own read state, so marking a notification read in
     * one portal leaves it unread in the other. [$portal] is 'staff' or 'owner'.
     *
     * Until the migration adding owner_read_at has run on a server, the owner
     * shares the staff's read_at as before, so a deploy that lands ahead of its
     * migration does not take the owner pages down.
     */
    public static function readColumn(string $portal): string
    {
        return $portal === 'owner' && self::ownerColumnExists() ? 'owner_read_at' : 'read_at';
    }

    // Asked once per request; the answer does not change while a page loads.
    private static ?bool $ownerColumnExists = null;

    private static function ownerColumnExists(): bool
    {
        return self::$ownerColumnExists ??= Schema::hasColumn((new static)->getTable(), 'owner_read_at');
    }

    public function scopeUnreadIn(Builder $query, string $portal): void
    {
        $query->whereNull(self::readColumn($portal));
    }

    public function isReadIn(string $portal): bool
    {
        return $this->{self::readColumn($portal)} !== null;
    }

    public function getIconAttribute(): string
    {
        return self::LEVELS[$this->level][0] ?? 'notifications';
    }

    public function getColourAttribute(): string
    {
        return self::LEVELS[$this->level][1] ?? 'grey';
    }
}
