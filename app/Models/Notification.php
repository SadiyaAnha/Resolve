<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'issue_id', 'comment_id', 'message'];

    protected $attributes = ['is_read' => false];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    /**
     * Feature 19: where opening this notification leads for this user, or null when it leads nowhere.
     *
     * - About a comment: that comment in the discussion, unless the post itself is hidden.
     * - About a post: the issue page, if the user may see it.
     * - The post was deleted: nowhere.
     */
    public function destinationFor(User $user): ?string
    {
        $issue = $this->issue;

        if ($issue === null) {
            return null;
        }

        if ($this->comment_id !== null) {
            return $issue->isApproved() && ! $issue->isHidden()
                ? route('issues.discussion', $issue).'#comment-'.$this->comment_id
                : null;
        }

        return $user->can('view', $issue) ? route('issues.show', $issue) : null;
    }

    public function markAsRead(): void
    {
        $this->is_read = true;
        $this->save();
    }
}
