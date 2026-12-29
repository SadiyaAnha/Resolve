<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Feature 17: lets a model be hidden by an admin. Used by Issue and Comment.
 * The model needs hidden_at, hidden_by and hidden_reason columns, and a 'hidden_at' => 'datetime' cast.
 */
trait Hideable
{
    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    /** Hidden content is visible to admins and to its own author only. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) return $query;
        return $query->where(function (Builder $visible) use ($user) {
            $visible->whereNull($this->qualifyColumn('hidden_at'));
            if (method_exists($this, 'author')) $visible->orWhere($this->qualifyColumn('user_id'), $user->id);
            elseif (method_exists($this, 'student')) $visible->orWhere($this->qualifyColumn('student_id'), $user->id);
        });
    }

    public function scopeNotHidden(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('hidden_at'));
    }

    public function scopeOnlyHidden(Builder $query): Builder
    {
        return $query->whereNotNull($this->qualifyColumn('hidden_at'));
    }
}