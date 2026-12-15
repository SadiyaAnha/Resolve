<?php

namespace App\Models;

use App\Models\Concerns\Hideable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use Hideable;

    protected $fillable = ['user_id', 'parent_id', 'body'];

    protected function casts(): array
    {
        return ['hidden_at' => 'datetime'];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_id')->oldest('id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(CommentLike::class);
    }

    /** Feature 17: students and staff can report a visible comment, but not their own. */
    public function canBeReportedBy(User $user): bool
    {
        return ($user->isStudent() || $user->isStaff())
            && ! $this->isHidden()
            && $this->user_id !== $user->id
            && $this->issue->isApproved()
            && ! $this->issue->isHidden();
    }
}