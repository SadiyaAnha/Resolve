<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Feature 22: one private message from one person to another. */
class DirectMessage extends Model
{
    // sender_id and read_at are left out on purpose, so form input can never set them.
    protected $fillable = ['recipient_id', 'body'];

    protected function casts(): array
    {
        return ['sender_id' => 'integer', 'recipient_id' => 'integer', 'read_at' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function isFrom(User $user): bool
    {
        return $this->sender_id === $user->id;
    }

    /** The person on the other side of this message. */
    public function otherPerson(User $user): User
    {
        return $this->isFrom($user) ? $this->recipient : $this->sender;
    }

    /** Every message this person sent or received. */
    public function scopeInvolving(Builder $query, User $user): Builder
    {
        return $query->where(fn (Builder $either) => $either
            ->where('sender_id', $user->id)
            ->orWhere('recipient_id', $user->id));
    }

    /** The conversation between two people, in both directions. */
    public function scopeBetween(Builder $query, User $one, User $two): Builder
    {
        return $query->where(fn (Builder $either) => $either
            ->where(fn (Builder $sent) => $sent->where('sender_id', $one->id)->where('recipient_id', $two->id))
            ->orWhere(fn (Builder $received) => $received->where('sender_id', $two->id)->where('recipient_id', $one->id)));
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
