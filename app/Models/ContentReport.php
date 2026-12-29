<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Feature 17: a report against a post (issue) or a comment. */
class ContentReport extends Model
{
    public const STATUS_PENDING = 'Pending';
    public const STATUS_HIDDEN = 'Hidden';     // the admin hid the post or comment
    public const STATUS_IGNORED = 'Ignored';   // the admin decided to leave it

    // Status and review fields are left out on purpose, so form input can never set them.
    protected $fillable = ['reporter_id', 'issue_id', 'comment_id', 'title', 'description'];

    protected $attributes = ['status' => self::STATUS_PENDING];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAboutComment(): bool
    {
        return $this->comment_id !== null;
    }

    /** The thing that was reported: the comment, or the post itself. */
    public function target(): Issue|Comment
    {
        return $this->isAboutComment() ? $this->comment : $this->issue;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /** Reports about one specific post, or one specific comment. */
    public function scopeAbout(Builder $query, Issue|Comment $target): Builder
    {
        return $target instanceof Comment
            ? $query->where('comment_id', $target->id)
            : $query->where('issue_id', $target->id)->whereNull('comment_id');
    }
}