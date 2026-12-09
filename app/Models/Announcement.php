<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Feature D3: a campus notice shown as a banner between starts_at and ends_at. */
class Announcement extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'Active';
    public const STATUS_SCHEDULED = 'Scheduled';
    public const STATUS_EXPIRED = 'Expired';

    // created_by is left out on purpose, so form input can never set it.
    protected $fillable = ['title', 'body', 'starts_at', 'ends_at', 'location_scope', 'department_scope'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Only announcements whose window includes right now: starts_at <= now <= ends_at. */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('starts_at', '<=', $now)->where('ends_at', '>=', $now);
    }

    public function status(): string
    {
        $now = now();

        if ($this->starts_at->gt($now)) {
            return self::STATUS_SCHEDULED;
        }

        return $this->ends_at->lt($now) ? self::STATUS_EXPIRED : self::STATUS_ACTIVE;
    }

    public function isCampusWide(): bool
    {
        return $this->location_scope === null && $this->department_scope === null;
    }

    /** "Campus-wide", "Library", "IT", or "Library · IT". */
    public function scopeLabel(): string
    {
        return $this->isCampusWide()
            ? 'Campus-wide'
            : collect([$this->location_scope, $this->department_scope])->filter()->implode(' · ');
    }
}
