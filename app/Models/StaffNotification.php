<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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
     * Staff and owner read the same notifications, but each portal keeps its
     * own read state, so marking them read in one leaves them unread in the
     * other. [$portal] is 'staff' or 'owner'.
     *
     * The staff's state is the read_at column. The owner's is kept outside the
     * table, in the cache store (the database cache table), so the notifications
     * table keeps its original columns: every id up to 'through' was marked
     * read with Mark all as read, and 'ids' are ones marked read one by one since.
     */
    private const OWNER_READ = 'staff_notifications.owner_read';

    /** @return array{through: int, ids: list<int>} */
    private static function ownerRead(): array
    {
        $read = Cache::get(self::OWNER_READ);

        // First use (or after the cache was cleared): start the owner from what
        // is read now, so old notifications do not all turn unread at once.
        if (! is_array($read)) {
            // Everything below the oldest unread one, plus any read ones above it.
            $oldestUnread = static::whereNull('read_at')->min('id');
            $through = $oldestUnread === null ? (int) static::max('id') : (int) $oldestUnread - 1;
            self::saveOwnerRead($through, static::whereNotNull('read_at')->where('id', '>', $through)->pluck('id')->map(fn ($id) => (int) $id)->all());

            return self::ownerRead();
        }

        return [
            'through' => (int) ($read['through'] ?? 0),
            'ids' => array_map('intval', $read['ids'] ?? []),
        ];
    }

    private static function saveOwnerRead(int $through, array $ids): void
    {
        // Ids at or below the mark-all point are covered by it already.
        $ids = array_values(array_unique(array_filter($ids, fn ($id) => $id > $through)));
        Cache::forever(self::OWNER_READ, ['through' => $through, 'ids' => $ids]);
    }

    public function scopeUnreadIn(Builder $query, string $portal): void
    {
        if ($portal !== 'owner') {
            $query->whereNull('read_at');

            return;
        }

        $read = self::ownerRead();
        $query->where($this->qualifyColumn('id'), '>', $read['through'])
            ->when($read['ids'], fn ($query) => $query->whereNotIn($this->qualifyColumn('id'), $read['ids']));
    }

    public function isReadIn(string $portal): bool
    {
        if ($portal !== 'owner') {
            return $this->read_at !== null;
        }

        $read = self::ownerRead();

        return $this->id <= $read['through'] || in_array($this->id, $read['ids'], true);
    }

    public function markReadIn(string $portal): void
    {
        if ($portal !== 'owner') {
            self::ownerRead(); // set the owner's state up first, from read_at as it is now
            $this->read_at ??= now();
            $this->save();

            return;
        }

        if (! $this->isReadIn('owner')) {
            $read = self::ownerRead();
            self::saveOwnerRead($read['through'], [...$read['ids'], $this->id]);
        }
    }

    public static function markAllReadIn(string $portal): void
    {
        if ($portal !== 'owner') {
            self::ownerRead(); // set the owner's state up first, from read_at as it is now
            static::unreadIn('staff')->update(['read_at' => now()]);

            return;
        }

        // Everything up to the newest notification; newer ones arrive unread.
        self::saveOwnerRead((int) static::max('id'), []);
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
