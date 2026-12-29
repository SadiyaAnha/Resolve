<?php

namespace App\Services;

use App\Models\DirectMessage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Feature 22: sending direct messages, the inbox, and finding someone to write to. */
class DirectMessageService
{
    public function send(User $sender, User $recipient, string $body): DirectMessage
    {
        return $sender->sentMessages()->create(['recipient_id' => $recipient->id, 'body' => $body]);
    }

    /** The newest message of each conversation, newest conversation first. */
    public function inbox(User $user): Paginator
    {
        $newestIds = DirectMessage::involving($user)
            ->selectRaw('MAX(id) as id')
            ->groupByRaw('CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END', [$user->id])
            ->pluck('id');

        return DirectMessage::whereIn('id', $newestIds)
            ->with('sender.role', 'recipient.role')
            ->latest('id')
            ->simplePaginate(20);
    }

    /** Unread messages per sender: [sender id => count]. */
    public function unreadBySender(User $user): Collection
    {
        return $user->receivedMessages()->unread()
            ->selectRaw('sender_id, COUNT(*) as total')
            ->groupBy('sender_id')
            ->pluck('total', 'sender_id');
    }

    /** One page of a conversation. Page 1 holds the newest messages, and each page reads oldest to newest. */
    public function conversation(User $user, User $other): Paginator
    {
        $page = DirectMessage::between($user, $other)->latest('id')->simplePaginate(50);

        return $page->setCollection($page->getCollection()->reverse()->values());
    }

    /** Opening a conversation reads what the other person sent. */
    public function markRead(User $reader, User $sender): void
    {
        $reader->receivedMessages()->unread()->where('sender_id', $sender->id)->update(['read_at' => now()]);
    }

    /** Students and staff whose name contains the search text, without the person searching. */
    public function findPeople(User $user, string $search): Collection
    {
        if ($search === '') {
            return collect();
        }

        // Match % and _ as ordinary characters. ! is the escape character on both SQLite and MySQL.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return User::with('role')
            ->whereHas('role', fn (Builder $role) => $role->whereIn('role_name', [Role::STUDENT, Role::STAFF]))
            ->whereKeyNot($user->id)
            ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
            ->orderBy('name')
            ->limit(20)
            ->get();
    }
}
